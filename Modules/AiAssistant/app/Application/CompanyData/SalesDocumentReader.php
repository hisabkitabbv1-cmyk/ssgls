<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\CompanyData;

use App\Domains\Contacts\Models\Customer;
use App\Domains\Purchases\Models\Bill;
use App\Domains\Purchases\Models\Expense;
use App\Domains\Purchases\Models\SupplierPaymentAllocation;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Models\Estimate;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Modules\AiAssistant\Contracts\TransportDataReader;
use Modules\LrReceipts\Application\LrPodService;
use Modules\LrReceipts\Models\LorryReceiptLrLink;

/**
 * Read-only, company-scoped queries for Estimates, Quotations, Invoice Receipts,
 * LR Receipts, Lorry Receipts (Challans), and the Dispatch Board.
 */
final class SalesDocumentReader
{
    public function __construct(
        private readonly MoneyPresenter $money,
        private readonly TransportDataReader $transport,
    ) {}

    /** @return array<string, mixed> */
    public function transportStats(int $companyId, string $startDate, string $endDate): array
    {
        $invoiceReceipts = Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_INVOICE_RECEIPT)
            ->whereBetween('invoice_date', [$startDate, $endDate]);

        $lrReceipts = Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->whereBetween('invoice_date', [$startDate, $endDate]);

        $lorryReceipts = Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)
            ->whereBetween('invoice_date', [$startDate, $endDate]);

        $quotations = Estimate::query()
            ->where('company_id', $companyId)
            ->where('template_name', 'quotation')
            ->whereBetween('estimate_date', [$startDate, $endDate]);

        $payments = Payment::query()
            ->where('company_id', $companyId)
            ->whereBetween('payment_date', [$startDate, $endDate]);

        $expenses = Expense::query()
            ->where('company_id', $companyId)
            ->whereBetween('expense_date', [$startDate, $endDate]);

        return [
            'invoice_receipts' => [
                'count' => (clone $invoiceReceipts)->count(),
                'total' => $this->money->ofCompany($companyId, (clone $invoiceReceipts)->sum('total')),
                'outstanding' => $this->money->ofCompany(
                    $companyId,
                    Invoice::query()
                        ->where('company_id', $companyId)
                        ->where('type', Invoice::TYPE_INVOICE_RECEIPT)
                        ->whereIn('paid_status', ['UNPAID', 'PARTIALLY_PAID'])
                        ->sum('due_amount')
                ),
            ],
            'lr_receipts' => [
                'count' => (clone $lrReceipts)->count(),
            ],
            'lorry_receipts' => [
                'count' => (clone $lorryReceipts)->count(),
                'total_hire' => $this->money->ofCompany($companyId, (clone $lorryReceipts)->sum('total')),
            ],
            'quotations' => [
                'count' => (clone $quotations)->count(),
                'total' => $this->money->ofCompany($companyId, (clone $quotations)->sum('total')),
            ],
            'payments_received' => [
                'count' => (clone $payments)->count(),
                'total' => $this->money->ofCompany($companyId, (clone $payments)->sum('amount')),
            ],
            'expenses' => [
                'count' => (clone $expenses)->count(),
                'total' => $this->money->ofCompany($companyId, (clone $expenses)->sum('amount')),
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    public function searchEstimates(int $companyId, bool $quotationsOnly, ?string $query, ?string $status, ?int $customerId, int $limit): array
    {
        $builder = Estimate::query()
            ->where('company_id', $companyId)
            ->with('customer:id,name')
            ->latest('estimate_date')
            ->limit($limit);

        if ($quotationsOnly) {
            $builder->where('template_name', 'quotation');
        } else {
            $builder->where(fn ($q) => $q->whereNull('template_name')->orWhere('template_name', '!=', 'quotation'));
        }

        if ($query !== null && $query !== '') {
            $builder->where(function ($q) use ($query): void {
                $q->where('estimate_number', 'like', "%{$query}%")
                    ->orWhere('reference_number', 'like', "%{$query}%")
                    ->orWhere('tr_quotation_subject', 'like', "%{$query}%");
            });
        }

        if ($status !== null && $status !== '') {
            $builder->where('status', strtoupper($status));
        }

        if ($customerId !== null) {
            $builder->where('customer_id', $customerId);
        }

        return $builder->get()->map(function (Estimate $estimate) use ($companyId, $quotationsOnly): array {
            $row = [
                'id' => $estimate->id,
                'number' => $estimate->estimate_number,
                'customer_id' => $estimate->customer_id,
                'customer_name' => $estimate->customer?->name,
                'date' => $this->asDate($estimate->estimate_date),
                'expiry_date' => $this->asDate($estimate->expiry_date),
                'status' => $estimate->status,
                'total' => $this->money->ofCompany($companyId, $estimate->total),
            ];

            if ($quotationsOnly) {
                $row['subject'] = $estimate->tr_quotation_subject;
                $row['validity_days'] = $estimate->tr_validity_days;
            }

            return $row;
        })->all();
    }

    /** @return array<string, mixed>|null */
    public function findEstimate(int $companyId, bool $quotationsOnly, string $number): ?array
    {
        $builder = Estimate::query()
            ->where('company_id', $companyId)
            ->where('estimate_number', $number)
            ->with(['customer:id,name,email,phone', 'items', 'taxes']);

        if ($quotationsOnly) {
            $builder->where('template_name', 'quotation');
        } else {
            $builder->where(fn ($q) => $q->whereNull('template_name')->orWhere('template_name', '!=', 'quotation'));
        }

        $estimate = $builder->first();
        if ($estimate === null) {
            return null;
        }

        $payload = [
            'id' => $estimate->id,
            'number' => $estimate->estimate_number,
            'reference_number' => $estimate->reference_number,
            'status' => $estimate->status,
            'date' => $this->asDate($estimate->estimate_date),
            'expiry_date' => $this->asDate($estimate->expiry_date),
            'sub_total' => $this->money->ofCompany($companyId, $estimate->sub_total),
            'tax' => $this->money->ofCompany($companyId, $estimate->tax),
            'discount' => $this->money->ofCompany($companyId, $estimate->discount_val),
            'total' => $this->money->ofCompany($companyId, $estimate->total),
            'notes' => $estimate->notes,
            'customer' => $estimate->customer ? [
                'id' => $estimate->customer->id,
                'name' => $estimate->customer->name,
                'email' => $estimate->customer->email,
                'phone' => $estimate->customer->phone,
            ] : null,
            'items' => $estimate->items->map(function ($item) use ($companyId, $quotationsOnly): array {
                $entry = [
                    'name' => $item->name,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'price' => $this->money->ofCompany($companyId, $item->price),
                    'total' => $this->money->ofCompany($companyId, $item->total),
                ];

                if ($quotationsOnly) {
                    $entry['from'] = $item->tr_from_name;
                    $entry['to'] = $item->tr_to_name;
                    $entry['truck_no'] = $item->tr_truck_no;
                    $entry['charged_weight'] = $item->tr_charged_weight;
                    $entry['rate'] = $item->tr_rate;
                }

                return $entry;
            })->all(),
            'taxes' => $estimate->taxes->map(fn ($tax): array => [
                'name' => $tax->name,
                'percent' => $tax->percent,
                'amount' => $this->money->ofCompany($companyId, $tax->amount),
            ])->all(),
        ];

        if ($quotationsOnly) {
            $payload['subject'] = $estimate->tr_quotation_subject;
            $payload['validity_days'] = $estimate->tr_validity_days;
            $payload['payment_terms'] = $estimate->tr_payment_terms;
            $payload['delivery_terms'] = $estimate->tr_delivery_terms;
        }

        return $payload;
    }

    /** @return list<array<string, mixed>> */
    public function searchInvoiceReceipts(int $companyId, ?string $query, ?string $status, ?int $customerId, int $limit): array
    {
        $builder = Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_INVOICE_RECEIPT)
            ->with('customer:id,name')
            ->latest('invoice_date')
            ->limit($limit);

        if ($query !== null && $query !== '') {
            $builder->where(function ($q) use ($query): void {
                $q->where('invoice_number', 'like', "%{$query}%")
                    ->orWhere('reference_number', 'like', "%{$query}%")
                    ->orWhere('tr_truck_no', 'like', "%{$query}%");
            });
        }

        $this->applyInvoiceStatus($builder, $status);

        if ($customerId !== null) {
            $builder->where('customer_id', $customerId);
        }

        return $builder->get()->map(fn (Invoice $inv): array => $this->receiptSummary($companyId, $inv))->all();
    }

    /** @return list<array<string, mixed>> */
    public function overdueInvoiceReceipts(int $companyId, int $limit): array
    {
        return Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_INVOICE_RECEIPT)
            ->where('overdue', true)
            ->with('customer:id,name')
            ->orderBy('due_date')
            ->limit($limit)
            ->get()
            ->map(fn (Invoice $inv): array => $this->receiptSummary($companyId, $inv))
            ->all();
    }

    /** @return array<string, mixed>|null */
    public function findInvoiceReceipt(int $companyId, string $number): ?array
    {
        $invoice = Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_INVOICE_RECEIPT)
            ->where('invoice_number', $number)
            ->with(['customer:id,name,email,phone', 'items', 'taxes'])
            ->first();

        if ($invoice === null) {
            return null;
        }

        $linkedLrIds = $invoice->items->pluck('source_lr_invoice_id')->filter()->unique()->values()->all();
        $linkedLrNumbers = $linkedLrIds !== []
            ? Invoice::query()->where('company_id', $companyId)->whereIn('id', $linkedLrIds)->pluck('invoice_number', 'id')
            : collect();

        return [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'reference_number' => $invoice->reference_number,
            'status' => $invoice->status,
            'paid_status' => $invoice->paid_status,
            'invoice_date' => $this->asDate($invoice->invoice_date),
            'due_date' => $this->asDate($invoice->due_date),
            'overdue' => (bool) $invoice->overdue,
            'sub_total' => $this->money->ofCompany($companyId, $invoice->sub_total),
            'tax' => $this->money->ofCompany($companyId, $invoice->tax),
            'discount' => $this->money->ofCompany($companyId, $invoice->discount_val),
            'total' => $this->money->ofCompany($companyId, $invoice->total),
            'due_amount' => $this->money->ofCompany($companyId, $invoice->due_amount),
            'notes' => $invoice->notes,
            'customer' => $invoice->customer ? [
                'id' => $invoice->customer->id,
                'name' => $invoice->customer->name,
                'email' => $invoice->customer->email,
                'phone' => $invoice->customer->phone,
            ] : null,
            'items' => $invoice->items->map(fn ($item): array => [
                'name' => $item->name,
                'consignment_number' => $item->tr_consignment_number,
                'consignment_date' => $item->tr_consignment_date,
                'from' => $item->tr_from_name,
                'to' => $item->tr_to_name,
                'truck_no' => $item->tr_truck_no,
                'packages' => $item->tr_pkg,
                'pkg_weight' => $item->tr_pkg_weight,
                'charged_weight' => $item->tr_charged_weight,
                'rate' => $item->tr_rate,
                'source_lr_number' => $item->source_lr_invoice_id ? $linkedLrNumbers->get($item->source_lr_invoice_id) : null,
                'total' => $this->money->ofCompany($companyId, $item->total),
            ])->all(),
            'taxes' => $invoice->taxes->map(fn ($tax): array => [
                'name' => $tax->name,
                'percent' => $tax->percent,
                'amount' => $this->money->ofCompany($companyId, $tax->amount),
            ])->all(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function searchLrReceipts(int $companyId, ?string $query, ?int $customerId, ?string $stage, int $limit): array
    {
        $board = $this->transport->dispatchBoard($companyId, [
            'query' => $query,
            'customer_id' => $customerId,
            'stage' => $stage,
            'limit' => $limit,
        ]);
        $cards = collect($board['cards'] ?? []);
        $lrs = Invoice::query()->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->whereIn('id', $cards->pluck('id')->all())
            ->with(['customer:id,name', 'items' => fn ($q) => $q->orderBy('id')])
            ->get()->keyBy('id');

        return $cards->map(function (array $card) use ($companyId, $lrs): ?array {
            $lr = $lrs->get($card['id']);
            if (! $lr instanceof Invoice) {
                return null;
            }
            $line = $lr->items->first();

            return [
                'id' => $lr->id,
                'lr_number' => $lr->invoice_number,
                'date' => $this->asDate($lr->invoice_date),
                'consignor' => $card['consignor'],
                'consignee' => $card['consignee'],
                'from' => $card['from'],
                'to' => $card['to'],
                'truck_no' => $card['vehicle'],
                'booked_truck_no' => $lr->tr_truck_no ?: $line?->tr_truck_no,
                'current_trip' => $card['current_trip'],
                'associated_trip' => $card['associated_trip'],
                'payment_mode' => $lr->tr_mode_of_payment,
                'dispatch_stage' => $card['status'],
                'board_status' => $card['board_status'],
                'pod_required' => (bool) $lr->tr_pod_required,
                'pod_status' => $card['pod_status'],
                'has_pod' => $card['pod_status'] === 'APPROVED',
                'pod_pending' => $card['pod_status'] === 'PENDING',
                'total' => $this->money->ofCompany($companyId, $lr->total),
            ];
        })->filter()->values()->all();
    }

    /** @return array<string, mixed>|null */
    public function findLrReceipt(int $companyId, string $lrNumber): ?array
    {
        $lr = Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->where('invoice_number', $lrNumber)
            ->with(['customer:id,name,phone', 'items' => fn ($q) => $q->orderBy('id')])
            ->first();

        if ($lr === null) {
            return null;
        }

        $journey = $this->transport->lrJourney($companyId, $lrNumber);

        $consignee = $lr->consignee_customer_id
            ? Customer::query()->where('company_id', $companyId)->find($lr->consignee_customer_id, ['id', 'name', 'phone'])
            : null;

        $linkedLorryNumbers = Schema::hasTable('lorry_receipt_lr_links')
            ? LorryReceiptLrLink::query()
                ->join('invoices as lorries', 'lorries.id', '=', 'lorry_receipt_lr_links.lorry_invoice_id')
                ->where('lorry_receipt_lr_links.lr_invoice_id', $lr->id)
                ->get(['lorries.id', 'lorries.invoice_number', 'lorries.tr_lorry_no'])
                ->map(fn ($row): array => [
                    'id' => (int) $row->id,
                    'challan_number' => $row->invoice_number,
                    'lorry_no' => $row->tr_lorry_no,
                ])
                ->all()
            : [];

        $billedOn = InvoiceItem::query()
            ->join('invoices as receipts', 'receipts.id', '=', 'invoice_items.invoice_id')
            ->where('invoice_items.source_lr_invoice_id', $lr->id)
            ->where('receipts.company_id', $companyId)
            ->where('receipts.type', Invoice::TYPE_INVOICE_RECEIPT)
            ->get(['receipts.id', 'receipts.invoice_number', 'receipts.paid_status', 'receipts.due_amount'])
            ->unique('id')
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'invoice_number' => $row->invoice_number,
                'paid_status' => $row->paid_status,
                'due_amount' => $this->money->ofCompany($companyId, $row->due_amount),
            ])
            ->values()
            ->all();

        $podFiles = collect(app(LrPodService::class)->files($lr));
        $approvedPodFiles = $podFiles->where('status', 'APPROVED')->pluck('name')->values()->all();
        $pendingPodFiles = $podFiles->where('status', 'PENDING')->pluck('name')->values()->all();

        $dispatchStage = $journey['operational_status'] ?? 'BOOKED';

        $firstLine = $lr->items->first();
        $currentLeg = collect($journey['journey_legs'] ?? [])->firstWhere('active', true);
        $currentVehicle = $currentLeg['trip']['vehicle'] ?? null;

        return [
            'id' => $lr->id,
            'lr_number' => $lr->invoice_number,
            'date' => $this->asDate($lr->invoice_date),
            'consignor' => $lr->tr_consignor ?: $lr->customer?->name,
            'consignor_phone' => $lr->tr_consignor_phone ?: $lr->customer?->phone,
            'consignor_gst' => $lr->tr_consignor_gst,
            'consignee' => $lr->tr_consignee ?: $consignee?->name,
            'consignee_phone' => $lr->tr_consignee_phone ?: $consignee?->phone,
            'consignee_gst' => $lr->tr_consignee_gst,
            'from' => $lr->tr_from_name ?: $firstLine?->tr_from_name,
            'to' => $lr->tr_to_name ?: $firstLine?->tr_to_name,
            'delivery_at' => $lr->tr_delivery_at,
            'truck_no' => $currentVehicle,
            'booked_truck_no' => $lr->tr_truck_no ?: $firstLine?->tr_truck_no,
            'description_of_goods' => $lr->tr_description_goods,
            'packages' => $lr->tr_no_of_packages,
            'actual_weight' => $lr->tr_actual_weight,
            'charged_weight' => $lr->tr_charged_weight,
            'eway_bill_no' => $lr->tr_eway_bill_no,
            'party_invoice_no' => $lr->tr_party_invoice_no,
            'goods_value' => is_numeric($lr->tr_goods_value)
                ? $this->money->ofCompany($companyId, $lr->tr_goods_value)
                : $lr->tr_goods_value,
            'mode_of_payment' => $lr->tr_mode_of_payment,
            'gst_payable_by' => $lr->tr_gst_payable_by,
            'total' => $this->money->ofCompany($companyId, $lr->total),
            'dispatch_stage' => $dispatchStage,
            'board_status' => $journey['board_status'] ?? 'BOOKED',
            'current_trip' => $journey['current_trip'] ?? null,
            'associated_trip' => $journey['associated_trip'] ?? null,
            'journey_legs' => $journey['journey_legs'] ?? [],
            'pod_status' => $journey['pod_status'] ?? null,
            'pod_required' => (bool) $lr->tr_pod_required,
            'pod_files' => $approvedPodFiles,
            'pending_pod_files' => $pendingPodFiles,
            'linked_lorries' => $linkedLorryNumbers,
            'historical_lorry_receipt_links' => $linkedLorryNumbers,
            'billed_invoice_receipts' => $billedOn,
            'notes' => $lr->notes,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function searchLorryReceipts(int $companyId, ?string $query, ?string $status, int $limit): array
    {
        $builder = Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)
            ->latest('invoice_date')
            ->limit($limit);

        if ($query !== null && $query !== '') {
            $builder->where(function ($q) use ($query): void {
                $q->where('invoice_number', 'like', "%{$query}%")
                    ->orWhere('tr_lorry_no', 'like', "%{$query}%")
                    ->orWhere('tr_owner_name', 'like', "%{$query}%")
                    ->orWhere('tr_driver_name', 'like', "%{$query}%")
                    ->orWhere('tr_broker_name', 'like', "%{$query}%")
                    ->orWhere('tr_from_name', 'like', "%{$query}%")
                    ->orWhere('tr_to_name', 'like', "%{$query}%");
            });
        }

        $this->applyInvoiceStatus($builder, $status);

        return $builder->get()->map(fn (Invoice $lorry): array => [
            'id' => $lorry->id,
            'challan_number' => $lorry->invoice_number,
            'date' => $this->asDate($lorry->invoice_date),
            'lorry_no' => $lorry->tr_lorry_no,
            'from' => $lorry->tr_from_name,
            'to' => $lorry->tr_to_name,
            'owner_name' => $lorry->tr_owner_name,
            'driver_name' => $lorry->tr_driver_name,
            'lorry_hire' => $this->money->ofCompany($companyId, $lorry->tr_lorry_hire ?? $lorry->tr_lorry_hire_amount ?? $lorry->total),
            'advance_paid' => $this->money->ofCompany($companyId, $lorry->tr_advance_paid_rs ?? $lorry->tr_advance_amount ?? 0),
            'paid_status' => $lorry->paid_status,
            'due_amount' => $this->money->ofCompany($companyId, $lorry->due_amount),
        ])->all();
    }

    /** @return array<string, mixed>|null */
    public function findLorryReceipt(int $companyId, string $challanNumber): ?array
    {
        $lorry = Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)
            ->where('invoice_number', $challanNumber)
            ->first();

        if ($lorry === null) {
            return null;
        }

        $linkedLrs = Schema::hasTable('lorry_receipt_lr_links')
            ? LorryReceiptLrLink::query()
                ->join('invoices as lrs', 'lrs.id', '=', 'lorry_receipt_lr_links.lr_invoice_id')
                ->where('lorry_receipt_lr_links.lorry_invoice_id', $lorry->id)
                ->get(['lrs.id', 'lrs.invoice_number', 'lrs.tr_from_name', 'lrs.tr_to_name'])
                ->map(fn ($row): array => [
                    'id' => (int) $row->id,
                    'lr_number' => $row->invoice_number,
                    'from' => $row->tr_from_name,
                    'to' => $row->tr_to_name,
                ])
                ->all()
            : [];

        $supplierBill = null;
        if ($lorry->tr_bill_id) {
            $bill = Bill::query()->where('company_id', $companyId)->find($lorry->tr_bill_id);
            if ($bill !== null) {
                $paid = (int) SupplierPaymentAllocation::query()->where('bill_id', $bill->id)->sum('amount');
                $supplierBill = [
                    'bill_id' => $bill->id,
                    'status' => $bill->status,
                    'total' => $this->money->ofCompany($companyId, $bill->total),
                    'paid' => $this->money->ofCompany($companyId, $paid),
                    'balance_due' => $this->money->ofCompany($companyId, (int) $bill->total - $paid),
                ];
            }
        }

        return [
            'id' => $lorry->id,
            'challan_number' => $lorry->invoice_number,
            'date' => $this->asDate($lorry->invoice_date),
            'from' => $lorry->tr_from_name,
            'to' => $lorry->tr_to_name,
            'lorry_no' => $lorry->tr_lorry_no,
            'owner' => [
                'name' => $lorry->tr_owner_name,
                'phone' => $lorry->tr_owner_phone,
                'pan' => $lorry->tr_owner_pan_no,
                'address' => $lorry->tr_owner_address,
            ],
            'driver' => [
                'name' => $lorry->tr_driver_name,
                'phone' => $lorry->tr_driver_phone,
                'licence_no' => $lorry->tr_driver_licence_no,
            ],
            'broker' => [
                'name' => $lorry->tr_broker_name,
                'phone' => $lorry->tr_broker_phone,
            ],
            'financials' => [
                'lorry_hire' => $this->money->ofCompany($companyId, $lorry->tr_lorry_hire ?? $lorry->tr_lorry_hire_amount ?? $lorry->total),
                'other_charges' => $this->money->ofCompany($companyId, $lorry->tr_add_other_charges ?? 0),
                'advance_paid' => $this->money->ofCompany($companyId, $lorry->tr_advance_paid_rs ?? $lorry->tr_advance_amount ?? 0),
                'less_other_branch' => $this->money->ofCompany($companyId, $lorry->tr_less_advance_other_branch_amount ?? 0),
                'less_deductions_claims' => $this->money->ofCompany($companyId, $lorry->tr_less_deduction_claims_amount ?? 0),
                'total' => $this->money->ofCompany($companyId, $lorry->total),
                'due_amount' => $this->money->ofCompany($companyId, $lorry->due_amount),
                'paid_status' => $lorry->paid_status,
            ],
            'supplier_bill' => $supplierBill,
            'linked_lr_receipts' => $linkedLrs,
            'remarks' => $lorry->tr_loading_remarks ?: $lorry->notes,
        ];
    }

    /** @return array<string, mixed> */
    public function dispatchBoard(int $companyId, ?string $stage, bool $attentionOnly, ?string $query, int $limit): array
    {
        return $this->transport->dispatchBoard($companyId, [
            'stage' => $stage,
            'attention_only' => $attentionOnly,
            'query' => $query,
            'limit' => $limit,
        ]);
    }

    /** @return array<string, mixed> */
    private function receiptSummary(int $companyId, Invoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'customer_id' => $invoice->customer_id,
            'customer_name' => $invoice->customer?->name,
            'invoice_date' => $this->asDate($invoice->invoice_date),
            'due_date' => $this->asDate($invoice->due_date),
            'status' => $invoice->status,
            'paid_status' => $invoice->paid_status,
            'total' => $this->money->ofCompany($companyId, $invoice->total),
            'due_amount' => $this->money->ofCompany($companyId, $invoice->due_amount),
            'overdue' => (bool) $invoice->overdue,
        ];
    }

    private function applyInvoiceStatus(mixed $builder, ?string $status): void
    {
        if ($status === null || $status === '') {
            return;
        }

        $normalized = strtoupper($status);
        if (in_array($normalized, ['PAID', 'UNPAID', 'PARTIALLY_PAID'], true)) {
            $builder->where('paid_status', $normalized);
        } elseif ($normalized === 'OVERDUE') {
            $builder->where('overdue', true);
        } else {
            $builder->where('status', $normalized);
        }
    }

    private function asDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $value instanceof Carbon ? $value->toDateString() : substr((string) $value, 0, 10);
    }
}
