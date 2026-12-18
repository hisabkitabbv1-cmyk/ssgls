<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Contacts\Models\Customer;
use App\Domains\Purchases\Models\Bill;
use App\Domains\Purchases\Models\SupplierPaymentAllocation;
use App\Domains\Receivables\Models\PaymentAllocation;
use App\Domains\Sales\Models\Invoice;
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
    /**
     * @return array<string, mixed>
     */
    public function for(Invoice $lr): array
    {
        $line = $lr->items()->orderBy('id')->first();

        return [
            'lr' => [
                'id' => $lr->id,
                'number' => $lr->invoice_number,
                'date' => $lr->invoice_date,
                'from' => $lr->tr_from_name ?: $line?->tr_from_name,
                'to' => $lr->tr_to_name ?: $line?->tr_to_name,
                'consignor' => $lr->customer?->name,
                'consignee' => $this->consigneeName($lr),
                'total' => (int) $lr->total,
                'status' => $lr->status,
            ],
            'invoice_receipts' => $this->invoiceReceipts($lr),
            'lorry_receipts' => $this->lorryReceipts($lr),
            'pod' => [
                'required' => (bool) $lr->tr_pod_required,
                'files' => $lr->getMedia(LrPodService::COLLECTION)
                    ->map(fn ($media): array => [
                        'id' => $media->id,
                        'name' => $media->file_name,
                        'url' => "/api/v1/invoices/{$lr->id}/pod/{$media->id}",
                    ])
                    ->values()
                    ->all(),
            ],
        ];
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
            ->with('customer:id,name')
            ->orderBy('id')
            ->get()
            ->map(fn (Invoice $receipt): array => [
                'id' => $receipt->id,
                'number' => $receipt->invoice_number,
                'date' => $receipt->invoice_date,
                'customer' => $receipt->customer?->name,
                'total' => (int) $receipt->total,
                'due_amount' => (int) $receipt->due_amount,
                'status' => $receipt->status,
                'payments' => PaymentAllocation::query()
                    ->where('invoice_id', $receipt->id)
                    ->with('payment:id,payment_number,payment_date')
                    ->get()
                    ->map(fn (PaymentAllocation $allocation): array => [
                        'id' => $allocation->payment?->id,
                        'number' => $allocation->payment?->payment_number,
                        'date' => $allocation->payment?->payment_date,
                        'amount' => (int) $allocation->amount,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lorryReceipts(Invoice $lr): array
    {
        $lorryIds = LorryReceiptLrLink::query()
            ->where('company_id', $lr->company_id)
            ->where('lr_invoice_id', $lr->id)
            ->pluck('lorry_invoice_id');

        return Invoice::query()
            ->whereIn('id', $lorryIds)
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)
            ->orderBy('id')
            ->get()
            ->map(function (Invoice $lorry): array {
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
                    'date' => $lorry->invoice_date,
                    'lorry_no' => $lorry->tr_lorry_no,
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
                        'date' => $allocation->payment?->payment_date,
                        'amount' => (int) $allocation->amount,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    private function consigneeName(Invoice $lr): ?string
    {
        if (! $lr->consignee_customer_id) {
            return null;
        }

        return Customer::query()->whereKey($lr->consignee_customer_id)->value('name');
    }
}
