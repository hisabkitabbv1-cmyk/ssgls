<?php

namespace App\Adapters\Contacts;

use App\Domains\Contacts\Contracts\CustomerPortalDashboardProvider;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Models\Estimate;
use App\Domains\Sales\Models\Invoice;
use App\Support\Modules\ModuleSwitch;

class EloquentCustomerPortalDashboardProvider implements CustomerPortalDashboardProvider
{
    public function get(Customer $customer): array
    {
        $transportMode = ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, $customer->company_id);
        $receiptType = $transportMode ? Invoice::TYPE_INVOICE_RECEIPT : Invoice::TYPE_INVOICE;

        $issuedInvoices = Invoice::whereCustomer($customer->id)
            ->where('status', '<>', 'DRAFT');

        if ($transportMode) {
            // Transport customers owe money only against invoice receipts;
            // LR and lorry receipts are transport documents, not receivables.
            $issuedInvoices->where('type', Invoice::TYPE_INVOICE_RECEIPT);
        }

        return [
            'due_amount' => (clone $issuedInvoices)->sum('due_amount'),
            'recentInvoices' => (clone $issuedInvoices)->take(5)->latest()->get(),
            'recentEstimates' => Estimate::whereCustomer($customer->id)
                ->where('status', '<>', 'DRAFT')
                ->take(5)
                ->latest()
                ->get(),
            'invoice_count' => (clone $issuedInvoices)->where('type', $receiptType)->count(),
            'lr_receipt_count' => $transportMode
                ? Invoice::whereCustomer($customer->id)
                    ->where('type', Invoice::TYPE_LR_RECEIPT)
                    ->where('status', '<>', 'DRAFT')
                    ->count()
                : 0,
            'estimate_count' => Estimate::whereCustomer($customer->id)
                ->where('status', '<>', 'DRAFT')
                ->count(),
            'payment_count' => Payment::whereCustomer($customer->id)->count(),
        ];
    }
}
