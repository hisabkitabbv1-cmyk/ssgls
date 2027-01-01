<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Purchases\Models\Bill;
use App\Domains\Receivables\Models\PaymentAllocation;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Support\Collection;
use Modules\LrReceipts\Models\Trip;

class TripFinanceQuery
{
    public function detail(Trip $trip): array
    {
        $trip->load(['legs.lr.customer', 'legs.lr.consigneeCustomer', 'legs.lr.items', 'lorryReceipt']);
        $lrIds = $trip->legs->pluck('lr_invoice_id')->unique()->values();
        $lines = InvoiceItem::query()->where('company_id', $trip->company_id)
            ->whereIn('source_lr_invoice_id', $lrIds)
            ->whereHas('invoice', fn ($query) => $query->where('type', Invoice::TYPE_INVOICE_RECEIPT))
            ->with('invoice.customer')->get();
        $receiptIds = $lines->pluck('invoice_id')->unique()->values();
        $receiptLrCounts = InvoiceItem::query()->where('company_id', $trip->company_id)
            ->whereIn('invoice_id', $receiptIds)->whereNotNull('source_lr_invoice_id')
            ->get(['invoice_id', 'source_lr_invoice_id'])->groupBy('invoice_id')
            ->map(fn (Collection $rows): int => $rows->pluck('source_lr_invoice_id')->unique()->count());
        $payments = PaymentAllocation::query()->whereIn('invoice_id', $receiptIds)
            ->whereHas('invoice', fn ($query) => $query->where('company_id', $trip->company_id)->where('type', Invoice::TYPE_INVOICE_RECEIPT))
            ->whereHas('payment', fn ($query) => $query->where('company_id', $trip->company_id))
            ->with(['invoice:id,invoice_number', 'payment:id,payment_number,payment_date'])
            ->orderBy('id')->get();
        $lorry = $trip->lorryReceipt;
        $bill = $lorry?->tr_bill_id
            ? Bill::query()->forCompany((int) $trip->company_id)->find($lorry->tr_bill_id)
            : null;
        $lorryCharges = (int) ($bill?->total ?? $lorry?->tr_net_amount_payable ?? 0);
        $paymentReceived = (int) $payments->sum(fn (PaymentAllocation $allocation): int => (int) $allocation->amount);

        return [
            'supplier' => $lorry === null ? null : [
                'lorry_receipt_id' => $lorry->id,
                'lorry_receipt_number' => $lorry->invoice_number,
                'vehicle_number' => $trip->vehicle_registration_number,
                'lorry_hire' => (int) $lorry->tr_lorry_hire_amount,
                'advance_paid' => (int) $lorry->tr_advance_amount,
                'total' => $lorryCharges,
                'balance_due' => (int) ($bill?->due_amount ?? max($lorryCharges - (int) $lorry->tr_advance_amount - (int) $lorry->tr_final_amount_paid, 0)),
                'pdf_url' => $lorry->invoice_pdf_url,
            ],
            'invoice_receipts' => $lines->groupBy('invoice_id')->map(fn (Collection $rows): array => [
                'id' => $rows->first()->invoice->id,
                'invoice_number' => $rows->first()->invoice->invoice_number,
                'customer' => $rows->first()->invoice->customer?->name,
                'total_amount' => (int) $rows->sum('total'),
            ])->values(),
            'lr_invoice_lines' => $lines->map(fn (InvoiceItem $line): array => [
                'lr_id' => (int) $line->source_lr_invoice_id,
                'invoice_id' => (int) $line->invoice_id,
                'invoice_number' => $line->invoice->invoice_number,
                'customer' => $line->invoice->customer?->name,
                'total_amount' => (int) $line->total,
                'status' => $line->invoice->status,
                'due_amount' => (int) $line->invoice->due_amount,
                'pdf_url' => $line->invoice->invoice_pdf_url,
                'shared_invoice' => (int) ($receiptLrCounts[$line->invoice_id] ?? 1) > 1,
            ])->values(),
            'customer_payments' => $payments->map(fn (PaymentAllocation $allocation): array => [
                'id' => $allocation->id,
                'payment_id' => $allocation->payment_id,
                'payment_number' => $allocation->payment->payment_number,
                'payment_date' => $allocation->payment->payment_date,
                'invoice_id' => $allocation->invoice_id,
                'invoice_number' => $allocation->invoice->invoice_number,
                'amount' => (int) $allocation->amount,
                'tds_amount' => (int) $allocation->tds_amount,
                'other_deduction_amount' => (int) $allocation->other_deduction_amount,
                'total_settled' => (int) $allocation->amount + (int) $allocation->tds_amount + (int) $allocation->other_deduction_amount,
            ])->values(),
            'profit_loss' => [
                'payment_received' => $paymentReceived,
                'lorry_charges' => $lorryCharges,
                'contribution' => $paymentReceived > 0 ? $paymentReceived - $lorryCharges : null,
                'unbilled_lr_count' => $lrIds->diff($lines->pluck('source_lr_invoice_id')->unique())->count(),
            ],
            'unbilled_lrs' => $trip->legs->unique('lr_invoice_id')
                ->reject(fn ($leg) => $lines->pluck('source_lr_invoice_id')->contains($leg->lr_invoice_id))
                ->map(function ($leg): ?array {
                    $lr = $leg->lr;
                    if (! $lr instanceof Invoice) {
                        return null;
                    }
                    $payableBy = strtoupper(trim((string) ($lr->tr_gst_payable_by ?? '')));
                    $consignorId = $lr->customer_id ? (int) $lr->customer_id : null;
                    $consigneeId = $lr->consignee_customer_id ? (int) $lr->consignee_customer_id : null;
                    $useConsignee = $payableBy === 'CONSIGNEE' && $consigneeId !== null;
                    $defaultId = $useConsignee ? $consigneeId : $consignorId;
                    $defaultName = $useConsignee ? $lr->consigneeCustomer?->name : $lr->customer?->name;

                    return [
                        'id' => (int) $lr->id,
                        'number' => $lr->invoice_number,
                        'from' => $leg->from_name ?: ($lr->tr_from_name ?: $lr->items->first()?->tr_from_name),
                        'to' => $leg->to_name ?: ($lr->tr_to_name ?: $lr->items->first()?->tr_to_name),
                        'consignor_id' => $consignorId,
                        'consignor_name' => $lr->customer?->name,
                        'consignee_id' => $consigneeId,
                        'consignee_name' => $lr->consigneeCustomer?->name,
                        'tr_gst_payable_by' => $payableBy !== '' ? $payableBy : null,
                        'default_customer_id' => $defaultId,
                        'default_customer_name' => $defaultName,
                        'default_role' => $useConsignee ? 'CONSIGNEE' : 'CONSIGNOR',
                    ];
                })->filter()->values(),
        ];
    }
}
