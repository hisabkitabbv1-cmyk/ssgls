<?php

namespace App\Adapters\Contacts;

use App\Domains\Contacts\Contracts\CustomerPortalDashboardProvider;
use App\Domains\Contacts\Contracts\CustomerStatsProvider;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Models\Estimate;
use App\Domains\Sales\Models\Invoice;
use App\Support\Modules\ModuleSwitch;

class EloquentCustomerPortalDashboardProvider implements CustomerPortalDashboardProvider
{
    public function __construct(
        private readonly CustomerStatsProvider $customerStatsProvider,
    ) {}

    public function get(
        Customer $customer,
        bool $previousYear = false,
        ?string $fromDate = null,
        ?string $toDate = null,
    ): array {
        $transportMode = ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, $customer->company_id);
        $receiptType = $transportMode ? Invoice::TYPE_INVOICE_RECEIPT : Invoice::TYPE_INVOICE;

        $issuedInvoices = Invoice::whereCustomer($customer->id)
            ->where('status', '<>', 'DRAFT');

        if ($transportMode) {
            // Transport customers owe money only against invoice receipts;
            // LR and lorry receipts are transport documents, not receivables.
            $issuedInvoices->where('type', Invoice::TYPE_INVOICE_RECEIPT);
        }

        $stats = $this->customerStatsProvider->get(
            $customer,
            $customer->company_id,
            $previousYear,
            $fromDate,
            $toDate,
        );
        $periodFrom = $stats['period']['from'];
        $periodTo = $stats['period']['to'];

        return [
            'chartData' => [
                'months' => $stats['months'],
                'invoiceTotals' => $stats['invoiceTotals'],
                'salesTotal' => $stats['salesTotal'],
                'period' => $stats['period'],
            ],
            'due_amount' => (clone $issuedInvoices)->sum('due_amount'),
            'due_invoice_count' => (clone $issuedInvoices)->where('due_amount', '>', 0)->count(),
            'recentInvoices' => (clone $issuedInvoices)
                ->with('customer:id,name')
                ->take(5)
                ->latest()
                ->get()
                ->map(static function (Invoice $invoice): array {
                    $customer = $invoice->getRelation('customer');

                    // Only the table's identity fields belong in this response;
                    // the model's appended admin fields need a staff context.
                    $invoice->setRelation('customer', null);
                    $data = $invoice->toArray();
                    $data['customer'] = [
                        'id' => $customer->id,
                        'name' => $customer->name,
                    ];

                    return $data;
                }),
            'recentLrReceipts' => $transportMode
                ? Invoice::whereCustomer($customer->id)
                    ->with('consigneeCustomer:id,name')
                    ->where('type', Invoice::TYPE_LR_RECEIPT)
                    ->latest()
                    ->take(5)
                    ->get()
                    ->map(static fn (Invoice $receipt): array => [
                        'id' => $receipt->id,
                        'invoice_number' => $receipt->invoice_number,
                        'formatted_invoice_date' => $receipt->formattedInvoiceDate,
                        'status' => $receipt->status,
                        'tr_consignee' => self::uppercase($receipt->consigneeCustomer?->name ?: $receipt->tr_consignee),
                        'tr_to_name' => $receipt->tr_to_name,
                        'tr_truck_no' => $receipt->tr_truck_no,
                    ])
                : collect(),
            'recentEstimates' => Estimate::whereCustomer($customer->id)
                ->where('status', '<>', 'DRAFT')
                ->take(5)
                ->latest()
                ->get(),
            'invoice_count' => (clone $issuedInvoices)
                ->where('type', $receiptType)
                ->whereBetween('invoice_date', [$periodFrom, $periodTo])
                ->count(),
            'lr_receipt_count' => $transportMode
                ? Invoice::whereCustomer($customer->id)
                    ->where('type', Invoice::TYPE_LR_RECEIPT)
                    ->whereBetween('invoice_date', [$periodFrom, $periodTo])
                    ->count()
                : 0,
            'estimate_count' => Estimate::whereCustomer($customer->id)
                ->where('status', '<>', 'DRAFT')
                ->count(),
            'payment_count' => Payment::whereCustomer($customer->id)->count(),
        ];
    }

    private static function uppercase(?string $value): ?string
    {
        return $value === null ? null : mb_strtoupper($value, 'UTF-8');
    }
}
