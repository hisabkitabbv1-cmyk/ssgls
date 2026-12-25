<?php

namespace App\Domains\Receivables\Http\Resources;

use App\Domains\Accounts\Http\Resources\CompanyResource;
use App\Domains\Contacts\Http\Resources\CustomerResource;
use App\Domains\Metadata\Http\Resources\CustomFieldValueResource;
use App\Domains\Money\Http\Resources\CurrencyResource;
use App\Domains\Sales\Http\Resources\InvoiceResource;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * A received payment as the admin API publishes it.
 *
 * Beyond the stored columns the payload carries three derived groups.
 *
 * The allocation rows come first. They are always published -- there is no
 * gate on them -- because the payment form needs to know which invoices the
 * money is sitting on before it can offer to re-shape it. When the caller has
 * not eager-loaded them they are fetched here, together with their invoices,
 * which is a query per serialised row; listings that care should load
 * `allocations.invoice` up front.
 *
 * From those rows come the four settlement figures: how much of the payment is
 * spoken for and how much is still free, once in the customer's currency and
 * once in the company's. The company-currency side needs a base amount even for
 * rows that never stored one, so a missing `base_amount` is derived from the
 * amount and the exchange rate, with a rate of zero read as one rather than
 * collapsing the figure to nothing.
 *
 * The trailing associations are each gated on an existence probe against the
 * database, so they are correct whether or not anything was eager loaded and
 * cost one query apiece per serialised row. That is the established shape of
 * this payload and is kept deliberately.
 */
class PaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     */
    public function toArray($request): array
    {
        $payment = $this->resource;

        $allocations = $payment->relationLoaded('allocations')
            ? $payment->allocations
            : $payment->allocations()->with('invoice')->get();

        $allocated = (int) $allocations->sum('amount');
        $baseAllocated = (int) $allocations->sum('base_amount');

        // HisabKitab feature — TDS allocation columns alongside the bank
        // amounts, on the Transport side of the master switch only. A company
        // on the vanilla (Invoice) side gets upstream's payload exactly.
        $tdsEnabled = ModuleSwitch::lrReceipts((int) $payment->company_id);

        $baseAmount = $this->baseAmount();
        $tdsAmount = (int) ($payment->tds_amount ?? 0);
        $baseTdsAmount = (int) ($payment->base_tds_amount ?? 0);
        $otherDeductionAmount = (int) ($payment->other_deduction_amount ?? 0);
        $baseOtherDeductionAmount = (int) ($payment->base_other_deduction_amount ?? 0);
        $allocatedBank = $allocated;
        $baseAllocatedBank = $baseAllocated;
        $allocatedTds = (int) $allocations->sum('tds_amount');
        $baseAllocatedTds = (int) $allocations->sum('base_tds_amount');
        $allocatedOtherDeduction = (int) $allocations->sum('other_deduction_amount');
        $baseAllocatedOtherDeduction = (int) $allocations->sum('base_other_deduction_amount');
        $totalSettledAllocated = $allocatedBank + $allocatedTds + $allocatedOtherDeduction;
        $baseTotalSettledAllocated = $baseAllocatedBank + $baseAllocatedTds + $baseAllocatedOtherDeduction;

        return [
            'id' => $payment->id,
            'payment_number' => $payment->payment_number,
            'payment_date' => $payment->payment_date,
            'notes' => $payment->getNotes(),
            'amount' => $payment->amount,
            // Upstream rows first; the TDS keys follow only while Transport is on.
            ...($tdsEnabled ? [
                'bank_amount' => max(0, (int) $payment->amount - $tdsAmount - $otherDeductionAmount),
                'tds_amount' => $tdsAmount,
                'base_tds_amount' => $baseTdsAmount,
                'other_deduction_amount' => $otherDeductionAmount,
                'base_other_deduction_amount' => $baseOtherDeductionAmount,
                'total_settlement_amount' => (int) $payment->amount,
            ] : []),
            'unique_hash' => $payment->unique_hash,
            'company_id' => $payment->company_id,
            'payment_method_id' => $payment->payment_method_id,
            'creator_id' => $payment->creator_id,
            'customer_id' => $payment->customer_id,
            'exchange_rate' => $payment->exchange_rate,
            'base_amount' => $baseAmount,
            'allocations' => $this->allocationRows($allocations),
            // Vanilla semantics exactly; with Transport on, "allocated" counts
            // bank + TDS together.
            'allocated_amount' => $tdsEnabled ? $totalSettledAllocated : $allocated,
            'unallocated_amount' => $tdsEnabled
                ? max(0, (int) $payment->amount - $totalSettledAllocated)
                : (int) $payment->amount - $allocated,
            ...($tdsEnabled ? [
                'allocated_bank_amount' => $allocatedBank,
                'allocated_tds_amount' => $allocatedTds,
                'unallocated_tds_amount' => max(0, $tdsAmount - $allocatedTds),
                'allocated_other_deduction_amount' => $allocatedOtherDeduction,
                'unallocated_other_deduction_amount' => max(0, $otherDeductionAmount - $allocatedOtherDeduction),
            ] : []),
            'base_allocated_amount' => $tdsEnabled ? $baseTotalSettledAllocated : $baseAllocated,
            'base_unallocated_amount' => $tdsEnabled
                ? max(0, $baseAmount - $baseTotalSettledAllocated)
                : $baseAmount - $baseAllocated,
            'currency_id' => $payment->currency_id,
            'transaction_id' => $payment->transaction_id,
            'sequence_number' => $payment->sequence_number,
            'formatted_created_at' => $payment->formattedCreatedAt,
            'formatted_payment_date' => $payment->formattedPaymentDate,
            'payment_pdf_url' => $payment->paymentPdfUrl,
            'customer' => $this->when(
                $payment->customer()->exists(),
                fn () => new CustomerResource($payment->customer)
            ),
            'payment_method' => $this->when(
                $payment->paymentMethod()->exists(),
                fn () => new PaymentMethodResource($payment->paymentMethod)
            ),
            'fields' => $this->when(
                $payment->fields()->exists(),
                fn () => CustomFieldValueResource::collection($payment->fields)
            ),
            'company' => $this->when(
                $payment->company()->exists(),
                fn () => new CompanyResource($payment->company)
            ),
            'currency' => $this->when(
                $payment->currency()->exists(),
                fn () => new CurrencyResource($payment->currency)
            ),
            'transaction' => $this->when(
                $payment->transaction()->exists(),
                fn () => new TransactionResource($payment->transaction)
            ),
        ];
    }

    /**
     * The payment's value in the company's currency.
     *
     * Older rows predate the stored column, so when it is absent the figure is
     * recomputed from the amount and the rate. A rate of zero -- or any other
     * falsy value -- stands in as one, which keeps such a payment at its face
     * value instead of reporting it as worth nothing.
     */
    private function baseAmount(): int
    {
        $payment = $this->resource;

        if ($payment->base_amount === null) {
            return (int) round($payment->amount * ($payment->exchange_rate ?: 1));
        }

        return (int) $payment->base_amount;
    }

    /**
     * One row per invoice this payment has been allocated against.
     *
     * The invoice is nested in full where there is one; an allocation whose
     * invoice cannot be resolved still reports its amounts.
     */
    private function allocationRows(Collection $allocations): Collection
    {
        // HisabKitab feature — the receipt consignment numbers and the TDS
        // columns ride along only on the Transport side; upstream's row shape
        // otherwise.
        $tdsEnabled = ModuleSwitch::lrReceipts((int) $this->resource->company_id);
        $consignmentsEnabled = $tdsEnabled && Schema::hasColumn('invoice_items', 'tr_consignment_number');

        return $allocations->map(function ($allocation) use ($tdsEnabled, $consignmentsEnabled) {
            $invoice = $allocation->invoice;
            $consignmentNumbers = [];

            if ($consignmentsEnabled && $invoice) {
                if ($invoice->relationLoaded('items')) {
                    $consignmentNumbers = $invoice->items
                        ->pluck('tr_consignment_number')
                        ->filter(fn ($v) => $v !== null && trim((string) $v) !== '')
                        ->unique()
                        ->values()
                        ->all();
                } else {
                    $consignmentNumbers = $invoice->items()
                        ->whereNotNull('tr_consignment_number')
                        ->where('tr_consignment_number', '!=', '')
                        ->pluck('tr_consignment_number')
                        ->unique()
                        ->values()
                        ->all();
                }
            }

            $tdsAmount = $tdsEnabled ? (int) ($allocation->tds_amount ?? 0) : 0;
            $baseTdsAmount = $tdsEnabled ? (int) ($allocation->base_tds_amount ?? 0) : 0;
            $otherDeductionAmount = $tdsEnabled ? (int) ($allocation->other_deduction_amount ?? 0) : 0;
            $baseOtherDeductionAmount = $tdsEnabled ? (int) ($allocation->base_other_deduction_amount ?? 0) : 0;

            return [
                'id' => $allocation->id,
                'invoice_id' => $allocation->invoice_id,
                'amount' => $allocation->amount,
                'base_amount' => $allocation->base_amount,
                ...($tdsEnabled ? [
                    'tds_amount' => $tdsAmount,
                    'base_tds_amount' => $baseTdsAmount,
                    'other_deduction_amount' => $otherDeductionAmount,
                    'base_other_deduction_amount' => $baseOtherDeductionAmount,
                    'total_amount' => (int) $allocation->amount + $tdsAmount + $otherDeductionAmount,
                    'consignment_numbers' => $consignmentNumbers,
                ] : []),
                'invoice' => $invoice ? new InvoiceResource($invoice) : null,
            ];
        });
    }
}
