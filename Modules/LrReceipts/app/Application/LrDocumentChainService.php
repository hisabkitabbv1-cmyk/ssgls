<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Purchases\Models\Bill;
use App\Domains\Purchases\Models\SupplierPaymentAllocation;
use App\Domains\Receivables\Models\PaymentAllocation;
use App\Domains\Receivables\Models\PaymentMethod;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Modules\LrReceipts\Models\LorryReceiptLrLink;

/**
 * Everything connected to one LR receipt, read in one pass: the invoice
 * receipts that bill it, the lorry receipts that carry it, the bill each lorry
 * receipt raises for its owner, the payments on each of those, and the proof
 * of delivery filed against the LR.
 *
 * Read-only. Amounts are in minor units, exactly as stored.
 */
final class LrDocumentChainService
{
    public function __construct(private readonly LrDocumentDateFormatter $dates, private readonly LrPodService $pods) {}

    /**
     * @return array<string, mixed>
     */
    public function for(Invoice $lr, bool|array $access = true): array
    {
        $access = is_array($access) ? array_merge([
            'revenue' => false,
            'costs' => false,
            'profitability' => false,
        ], $access) : [
            'revenue' => $access,
            'costs' => $access,
            'profitability' => $access,
        ];
        $line = $lr->items()->orderBy('id')->first();
        $lorries = $this->lorries($lr);
        $lr->load([
            'customer' => fn ($query) => $query->where('company_id', $lr->company_id),
            'consigneeCustomer' => fn ($query) => $query->where('company_id', $lr->company_id),
        ]);

        $podFiles = $this->pods->files($lr);
        $data = [
            'lr' => [
                'id' => $lr->id,
                'number' => $lr->invoice_number,
                'date' => $this->dates->format($lr, $lr->invoice_date),
                'from' => $lr->tr_from_name ?: $line?->tr_from_name,
                'to' => $lr->tr_to_name ?: $line?->tr_to_name,
                'consignor' => $lr->customer?->name,
                'consignee' => $lr->consigneeCustomer?->name,
                'total' => (int) $lr->total,
                'status' => $lr->status,
            ],
            'invoice_receipts' => $this->invoiceReceipts($lr),
            'lorry_receipts' => $this->lorryReceipts($lr, $lorries, $access['costs'], $access['profitability']),
            'contacts' => $this->contacts($lr, $lorries),
            'pod' => [
                'required' => (bool) $lr->tr_pod_required,
                'files' => $podFiles,
                'has_approved' => collect($podFiles)->contains(fn (array $file): bool => $file['status'] === 'APPROVED'),
                'pending_count' => collect($podFiles)->where('status', 'PENDING')->count(),
            ],
        ];

        if (! $access['revenue']) {
            unset($data['lr']['total']);
            $data['invoice_receipts'] = array_map(function (array $receipt): array {
                unset($receipt['total'], $receipt['due_amount'], $receipt['consignment']);
                $receipt['payments'] = [];

                return $receipt;
            }, $data['invoice_receipts']);
        }

        if (! $access['costs']) {
            $data['lorry_receipts'] = array_map(function (array $lorry): array {
                unset($lorry['hire_particulars'], $lorry['final_payment_details'], $lorry['supplier_cost'], $lorry['trip_analysis']);
                $lorry['bill'] = null;
                $lorry['supplier_payments'] = [];

                return $lorry;
            }, $data['lorry_receipts']);
        } elseif (! $access['profitability']) {
            $data['lorry_receipts'] = array_map(function (array $lorry): array {
                unset($lorry['trip_analysis']);

                return $lorry;
            }, $data['lorry_receipts']);
        }

        return $data;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function invoiceReceipts(Invoice $lr): array
    {
        return Invoice::query()
            ->where('company_id', $lr->company_id)
            ->where('type', Invoice::TYPE_INVOICE_RECEIPT)
            ->whereHas('items', fn ($query) => $query->where('source_lr_invoice_id', $lr->id))
            ->with([
                'customer:id,name',
                'items' => fn ($query) => $query->where('source_lr_invoice_id', $lr->id),
            ])
            ->orderBy('id')
            ->get()
            ->map(function (Invoice $receipt) use ($lr): array {
                $line = $receipt->items->first();

                return [
                    'id' => $receipt->id,
                    'number' => $receipt->invoice_number,
                    'date' => $this->dates->format($lr, $receipt->invoice_date),
                    'customer' => $receipt->customer?->name,
                    'total' => (int) $receipt->total,
                    'due_amount' => (int) $receipt->due_amount,
                    'status' => $receipt->status,
                    'consignment' => $line ? [
                        'consignment_no' => $line->tr_consignment_number,
                        'rate' => (int) $line->tr_rate,
                        'other_charge' => (int) $line->tr_other_charge,
                        'lr_charge' => (int) $line->tr_lr_charge,
                        'dd_charge' => (int) $line->tr_dd_charge,
                        'amount' => (int) $line->total,
                    ] : null,
                    'payments' => PaymentAllocation::query()
                        ->where('invoice_id', $receipt->id)
                        ->with('payment:id,payment_number,payment_date')
                        ->get()
                        ->map(fn (PaymentAllocation $allocation): array => [
                            'id' => $allocation->payment?->id,
                            'number' => $allocation->payment?->payment_number,
                            'date' => $this->dates->format($lr, $allocation->payment?->payment_date),
                            'amount' => (int) $allocation->amount,
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  EloquentCollection<int, Invoice>  $lorries
     * @return list<array<string, mixed>>
     */
    private function lorryReceipts(Invoice $lr, EloquentCollection $lorries, bool $includeCosts, bool $includeProfitability): array
    {
        $tripAnalysis = $includeCosts && $includeProfitability ? $this->tripAnalysis($lr, $lorries) : [];
        $paymentMethods = PaymentMethod::query()->whereIn('id', $lorries->flatMap(fn (Invoice $lorry): array => [
            $lorry->tr_advance_payment_method_id,
            $lorry->tr_final_payment_method_id,
        ])->filter()->unique())->pluck('name', 'id');

        return $lorries->map(function (Invoice $lorry) use ($paymentMethods, $tripAnalysis): array {
            $bill = $lorry->tr_bill_id ? Bill::query()->find($lorry->tr_bill_id) : null;

            $allocations = $bill
                ? SupplierPaymentAllocation::query()
                    ->where('bill_id', $bill->id)
                    ->with('payment:id,number,payment_date')
                    ->get()
                : collect();

            return [
                'id' => $lorry->id,
                'number' => $lorry->invoice_number,
                'date' => $this->dates->format($lorry, $lorry->invoice_date),
                'lorry_no' => $lorry->tr_lorry_no,
                'hire_particulars' => [
                    'paid_to' => $lorry->tr_paid_to,
                    'lorry_hire_amount' => (int) $lorry->tr_lorry_hire_amount,
                    'other_charges_amount' => (int) $lorry->tr_other_charges_amount,
                    'advance_payment_method' => $paymentMethods->get($lorry->tr_advance_payment_method_id),
                    'advance_on' => $this->dates->format($lorry, $lorry->tr_advance_on),
                    'advance_bank' => $lorry->tr_advance_bank,
                    'advance_amount' => (int) $lorry->tr_advance_amount,
                    'balance_remaining' => (int) $lorry->tr_balance_amount,
                    'loaded_by' => $lorry->tr_loaded_by,
                ],
                'final_payment_details' => [
                    'final_paid_to' => $lorry->tr_final_paid_to,
                    'detention_amount' => (int) $lorry->tr_detention_amount,
                    'extra_hire_amount' => (int) $lorry->tr_extra_hire_amount,
                    'final_other_amount' => (int) $lorry->tr_final_other_amount,
                    'less_advance_other_branch_amount' => (int) $lorry->tr_less_advance_other_branch_amount,
                    'less_deduction_claims_amount' => (int) $lorry->tr_less_deduction_claims_amount,
                    'final_balance_paid_at' => $lorry->tr_final_balance_paid_at,
                    'final_balance_on' => $this->dates->format($lorry, $lorry->tr_final_balance_on),
                    'final_payment_method' => $paymentMethods->get($lorry->tr_final_payment_method_id),
                    'final_bank' => $lorry->tr_final_bank,
                    'net_amount_payable' => (int) $lorry->tr_net_amount_payable,
                    'final_amount_paid' => (int) $lorry->tr_final_amount_paid,
                ],
                'supplier_cost' => (int) $lorry->tr_net_amount_payable,
                'trip_analysis' => $tripAnalysis[$lorry->id] ?? null,
                'bill' => $bill ? [
                    'id' => $bill->id,
                    'number' => $bill->number,
                    'total' => (int) $bill->total,
                    'paid' => (int) $allocations->sum('amount'),
                    'due' => (int) $bill->total - (int) $allocations->sum('amount'),
                ] : null,
                'supplier_payments' => $allocations->map(fn (SupplierPaymentAllocation $allocation): array => [
                    'id' => $allocation->payment?->id,
                    'number' => $allocation->payment?->number,
                    'date' => $this->dates->format($lorry, $allocation->payment?->payment_date),
                    'amount' => (int) $allocation->amount,
                ])->values()->all(),
            ];
        })
            ->values()
            ->all();
    }

    /**
     * Customer billing for every LR on each trip, never the unrelated lines or
     * whole total of a shared Invoice Receipt. Margin is revenue-based.
     *
     * @param  EloquentCollection<int, Invoice>  $lorries
     * @return array<int, array<string, mixed>>
     */
    private function tripAnalysis(Invoice $lr, EloquentCollection $lorries): array
    {
        $links = LorryReceiptLrLink::query()
            ->where('company_id', $lr->company_id)
            ->whereIn('lorry_invoice_id', $lorries->pluck('id'))
            ->get()
            ->groupBy('lorry_invoice_id');
        $lrIds = $links->flatten(1)->pluck('lr_invoice_id')->unique()->values();
        $billingByLr = InvoiceItem::query()
            ->where('company_id', $lr->company_id)
            ->whereIn('source_lr_invoice_id', $lrIds)
            ->whereHas('invoice', fn ($query) => $query->where('company_id', $lr->company_id)
                ->where('type', Invoice::TYPE_INVOICE_RECEIPT))
            ->get(['source_lr_invoice_id', 'total'])
            ->groupBy('source_lr_invoice_id')
            ->map(fn (Collection $items): int => (int) $items->sum('total'));

        return $lorries->mapWithKeys(function (Invoice $lorry) use ($links, $billingByLr): array {
            $tripLrIds = $links->get($lorry->id, collect())->pluck('lr_invoice_id')->unique()->values();
            $billing = (int) $billingByLr->only($tripLrIds->all())->sum();
            $cost = (int) $lorry->tr_net_amount_payable;
            $result = $billing - $cost;

            return [$lorry->id => [
                'lr_count' => $tripLrIds->count(),
                'customer_billing' => $billing,
                'supplier_cost' => $cost,
                'result' => $result,
                'status' => $result > 0 ? 'profit' : ($result < 0 ? 'loss' : 'break_even'),
                'margin_percent' => $billing > 0 ? round($result / $billing * 100, 2) : null,
            ]];
        })->all();
    }

    /**
     * @return EloquentCollection<int, Invoice>
     */
    private function lorries(Invoice $lr): EloquentCollection
    {
        $lorryIds = LorryReceiptLrLink::query()
            ->where('company_id', $lr->company_id)
            ->where('lr_invoice_id', $lr->id)
            ->pluck('lorry_invoice_id');

        return Invoice::query()
            ->where('company_id', $lr->company_id)
            ->whereIn('id', $lorryIds)
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)
            ->orderBy('id')
            ->get();
    }

    /**
     * Only people with at least one useful detail are returned. A name or a
     * phone can be absent independently; the interface renders what remains.
     *
     * @param  EloquentCollection<int, Invoice>  $lorries
     * @return list<array<string, mixed>>
     */
    private function contacts(Invoice $lr, EloquentCollection $lorries): array
    {
        $contacts = array_values(array_filter([
            $this->contact('consignor', $lr->customer?->name, $lr->customer?->phone),
            $this->contact('consignee', $lr->consigneeCustomer?->name, $lr->consigneeCustomer?->phone),
        ]));

        foreach ($lorries as $lorry) {
            $context = [
                'id' => $lorry->id,
                'number' => $lorry->invoice_number,
                'lorry_no' => $lorry->tr_lorry_no,
            ];

            foreach (['owner', 'driver', 'broker'] as $role) {
                $contact = $this->contact($role, $lorry->{"tr_{$role}_name"}, $lorry->{"tr_{$role}_phone"}, $context);
                if ($contact !== null) {
                    $contacts[] = $contact;
                }
            }
        }

        return $contacts;
    }

    /**
     * @param  array{id: int, number: string, lorry_no: string|null}|null  $lorry
     * @return array<string, mixed>|null
     */
    private function contact(string $role, ?string $name, ?string $phone, ?array $lorry = null): ?array
    {
        $name = $this->present($name);
        $phone = $this->present($phone);

        if ($name === null && $phone === null) {
            return null;
        }

        return ['role' => $role, 'name' => $name, 'phone' => $phone, 'lorry_receipt' => $lorry];
    }

    private function present(?string $value): ?string
    {
        $value = trim($value ?? '');

        return $value === '' ? null : $value;
    }
}
