<?php

// HisabKitab feature — this file carries HisabKitab changes.

namespace App\Domains\Receivables\Application;

use App\Domains\Receivables\Contracts\InvoiceBalanceUpdater;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Receivables\Models\PaymentAllocation;
use App\Domains\Sales\Jobs\GenerateInvoicePdfJob;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Audit\Application\AuditRecorder;
use App\Platform\Audit\Application\AuditSnapshot;
use App\Support\Modules\ModuleSwitch;
use App\Support\MoneyConversion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentAllocationService
{
    public function __construct(
        private readonly InvoiceBalanceUpdater $invoiceBalanceUpdater,
        private readonly AuditRecorder $audit,
        private readonly AuditSnapshot $auditSnapshots,
    ) {}

    /**
     * Replace the complete allocation set for a payment. Empty allocations are
     * valid and represent unapplied customer credit.
     */
    public function replace(Payment $payment, array $allocations, bool $consolidatePaidNotice = false): Payment
    {
        return DB::transaction(function () use ($payment, $allocations, $consolidatePaidNotice): Payment {
            $lockedPayment = Payment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $receiptIds = $this->replaceLocked($lockedPayment, $allocations, consolidatePaidNotice: $consolidatePaidNotice);
            $this->queueInvoiceReceiptPdfRefreshes($receiptIds);

            return $lockedPayment;
        });
    }

    /**
     * Atomically apply existing unapplied credit to one or more invoices. The
     * supplied rows are additive: existing allocations remain in place.
     */
    public function applyCustomerCredits(int $companyId, int $customerId, array $allocations): void
    {
        DB::transaction(function () use ($companyId, $customerId, $allocations): void {
            $this->assertCreditRows($allocations);
            // HisabKitab feature — TDS columns are a Transport-side concept.
            $tdsEnabled = ModuleSwitch::lrReceipts($companyId);

            $paymentIds = collect($allocations)->pluck('payment_id')->map(fn ($id) => (int) $id)->unique()->sort()->values();
            $invoiceIds = collect($allocations)->pluck('invoice_id')->map(fn ($id) => (int) $id)->unique()->sort()->values();

            $payments = Payment::query()
                ->whereIn('id', $paymentIds)
                ->where('company_id', $companyId)
                ->where('customer_id', $customerId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($payments->count() !== $paymentIds->count()) {
                throw ValidationException::withMessages([
                    'allocations' => ['payment_allocation_payment_not_found'],
                ]);
            }

            $existingInvoiceIds = PaymentAllocation::query()
                ->whereIn('payment_id', $paymentIds)
                ->pluck('invoice_id');
            $allInvoiceIds = $existingInvoiceIds->concat($invoiceIds)->unique()->sort()->values();

            // Lock every invoice before changing any allocation. This is the
            // same lock order used by replaceLocked(), avoiding overspending
            // the balance when two credits target the same invoice.
            Invoice::query()
                ->whereIn('id', $allInvoiceIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $receiptIds = [];

            foreach ($payments as $payment) {
                $auditBefore = $this->auditSnapshots->payment($payment);
                $existing = $payment->allocations()
                    ->get(['invoice_id', 'amount', 'tds_amount', 'other_deduction_amount'])
                    ->map(fn (PaymentAllocation $allocation) => [
                        'invoice_id' => (int) $allocation->invoice_id,
                        'amount' => (int) $allocation->amount,
                        'tds_amount' => $tdsEnabled ? (int) ($allocation->tds_amount ?? 0) : 0,
                        'other_deduction_amount' => $tdsEnabled ? (int) ($allocation->other_deduction_amount ?? 0) : 0,
                    ]);
                $extra = collect($allocations)
                    ->where('payment_id', $payment->id)
                    ->map(fn (array $allocation) => [
                        'invoice_id' => (int) $allocation['invoice_id'],
                        'amount' => (int) $allocation['amount'],
                        'tds_amount' => $tdsEnabled ? (int) ($allocation['tds_amount'] ?? 0) : 0,
                        'other_deduction_amount' => $tdsEnabled ? (int) ($allocation['other_deduction_amount'] ?? 0) : 0,
                    ]);

                $target = $existing->concat($extra)
                    ->groupBy('invoice_id')
                    ->map(fn (Collection $rows, $invoiceId) => [
                        'invoice_id' => (int) $invoiceId,
                        'amount' => $rows->sum('amount'),
                        'tds_amount' => $rows->sum('tds_amount'),
                        'other_deduction_amount' => $rows->sum('other_deduction_amount'),
                    ])
                    ->values()
                    ->all();

                $receiptIds = [
                    ...$receiptIds,
                    ...$this->replaceLocked($payment, $target, true),
                ];
                $payment->load(['allocations', 'fields.customField']);
                $this->audit->updated($payment, $auditBefore, $this->auditSnapshots->payment($payment), action: 'allocations_changed');
            }

            $this->queueInvoiceReceiptPdfRefreshes($receiptIds);
        });
    }

    /**
     * @return list<int> Invoice Receipt ids whose settlement presentation changed.
     */
    private function replaceLocked(Payment $payment, array $allocations, bool $invoicesAlreadyLocked = false, bool $consolidatePaidNotice = false): array
    {
        // HisabKitab feature — TDS semantics exist only on the Transport side
        // of the master switch; a company on the vanilla (Invoice) side runs
        // upstream's allocation math with tds pinned to zero.
        $tdsEnabled = ModuleSwitch::lrReceipts((int) $payment->company_id);

        $allocations = $this->normaliseAllocations($allocations, $tdsEnabled);
        $this->assertAllocationTotal($payment, $allocations, $tdsEnabled);

        $oldInvoiceIds = $payment->allocations()->pluck('invoice_id');
        $invoiceIds = collect($allocations)->pluck('invoice_id')->unique()->sort()->values();
        $affectedIds = $oldInvoiceIds->concat($invoiceIds)->unique()->sort()->values();

        // Old and new invoice rows share one sorted lock set. Clearing or
        // moving an allocation changes an old invoice's available balance just
        // as much as allocating to a new invoice does.
        $invoices = $affectedIds->isEmpty()
            ? collect()
            : Invoice::query()
                ->whereIn('id', $affectedIds)
                ->orderBy('id')
                ->when(! $invoicesAlreadyLocked, fn ($query) => $query->lockForUpdate())
                ->get()
                ->keyBy('id');

        if ($invoices->whereIn('id', $invoiceIds)->count() !== $invoiceIds->count()) {
            throw ValidationException::withMessages([
                'allocations' => ['payment_allocation_invoice_not_found'],
            ]);
        }

        foreach ($allocations as $allocation) {
            $invoice = $invoices->get($allocation['invoice_id']);
            $this->assertInvoiceCanReceiveAllocation(
                $payment,
                $invoice,
                $allocation['amount'],
                (int) ($allocation['tds_amount'] ?? 0),
                (int) ($allocation['other_deduction_amount'] ?? 0),
            );
        }

        $payment->allocations()->delete();

        foreach ($this->baseAmounts($payment, $allocations) as $allocation) {
            $payment->allocations()->create($allocation);
        }

        foreach ($invoices as $invoice) {
            $this->invoiceBalanceUpdater->recalculate($invoice, $consolidatePaidNotice ? (int) $payment->id : null);
        }

        return $invoices
            ->where('type', Invoice::TYPE_INVOICE_RECEIPT)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Refresh only the archived presentation after the allocation transaction
     * is durable. Standard invoice archives retain their existing behavior.
     *
     * @param  list<int>  $invoiceIds
     */
    private function queueInvoiceReceiptPdfRefreshes(array $invoiceIds): void
    {
        foreach (collect($invoiceIds)->unique() as $invoiceId) {
            DB::afterCommit(function () use ($invoiceId): void {
                $invoice = Invoice::query()->find($invoiceId);

                if (! $invoice || $invoice->type !== Invoice::TYPE_INVOICE_RECEIPT) {
                    return;
                }

                GenerateInvoicePdfJob::dispatch($invoice, true)->afterCommit();
            });
        }
    }

    private function normaliseAllocations(array $allocations, bool $tdsEnabled): array
    {
        $invoiceIds = collect($allocations)->pluck('invoice_id');

        if ($invoiceIds->count() !== $invoiceIds->unique()->count()) {
            throw ValidationException::withMessages([
                'allocations' => ['payment_allocation_duplicate_invoice'],
            ]);
        }

        $normalised = collect($allocations)
            ->map(function (array $allocation) use ($tdsEnabled): array {
                if (! array_key_exists('invoice_id', $allocation) || ! array_key_exists('amount', $allocation)) {
                    throw ValidationException::withMessages([
                        'allocations' => ['payment_allocation_invalid'],
                    ]);
                }

                if (! $this->isInteger($allocation['invoice_id']) || ! $this->isInteger($allocation['amount'])) {
                    throw ValidationException::withMessages([
                        'allocations' => ['payment_allocation_invalid'],
                    ]);
                }

                $tdsAmount = $tdsEnabled && isset($allocation['tds_amount']) && $this->isInteger($allocation['tds_amount'])
                    ? (int) $allocation['tds_amount']
                    : 0;

                $otherDeductionAmount = $tdsEnabled && isset($allocation['other_deduction_amount']) && $this->isInteger($allocation['other_deduction_amount'])
                    ? (int) $allocation['other_deduction_amount']
                    : 0;

                return [
                    'invoice_id' => (int) $allocation['invoice_id'],
                    'amount' => (int) $allocation['amount'],
                    'tds_amount' => $tdsAmount,
                    'other_deduction_amount' => $otherDeductionAmount,
                ];
            })
            ->sortBy('invoice_id')
            ->values()
            ->all();

        foreach ($normalised as $allocation) {
            if ($tdsEnabled
                ? ($allocation['invoice_id'] < 1
                    || $allocation['amount'] < 0
                    || $allocation['tds_amount'] < 0
                    || $allocation['other_deduction_amount'] < 0
                    || ($allocation['amount'] + $allocation['tds_amount'] + $allocation['other_deduction_amount']) < 1)
                // Upstream: every allocation row must carry at least one unit.
                : ($allocation['invoice_id'] < 1 || $allocation['amount'] < 1)
            ) {
                throw ValidationException::withMessages([
                    'allocations' => ['payment_allocation_invalid'],
                ]);
            }
        }

        return $normalised;
    }

    private function assertAllocationTotal(Payment $payment, array $allocations, bool $tdsEnabled): void
    {
        if ((int) $payment->amount < 1) {
            throw ValidationException::withMessages([
                'amount' => ['payment_amount_must_be_positive'],
            ]);
        }

        $totalSettledAllocations = (int) collect($allocations)->sum(
            fn (array $allocation): int => (int) $allocation['amount']
                + (int) ($allocation['tds_amount'] ?? 0)
                + (int) ($allocation['other_deduction_amount'] ?? 0)
        );

        if ($totalSettledAllocations > (int) $payment->amount) {
            throw ValidationException::withMessages([
                'allocations' => ['payment_allocation_exceeds_payment_amount'],
            ]);
        }
        if (! $tdsEnabled) {
            return;
        }

        $paymentTds = (int) ($payment->tds_amount ?? 0);
        $totalAllocatedTds = (int) collect($allocations)->sum('tds_amount');

        if ($paymentTds > 0 && $totalAllocatedTds > $paymentTds) {
            throw ValidationException::withMessages([
                'allocations' => ['payment_allocation_exceeds_tds_amount'],
            ]);
        }

        $paymentOtherDeduction = (int) ($payment->other_deduction_amount ?? 0);
        $totalAllocatedOtherDeduction = (int) collect($allocations)->sum('other_deduction_amount');

        if ($paymentOtherDeduction > 0 && $totalAllocatedOtherDeduction > $paymentOtherDeduction) {
            throw ValidationException::withMessages([
                'allocations' => ['payment_allocation_exceeds_other_deduction_amount'],
            ]);
        }
    }

    private function assertInvoiceCanReceiveAllocation(Payment $payment, Invoice $invoice, int $amount, int $tdsAmount = 0, int $otherDeductionAmount = 0): void
    {
        if (
            (int) $invoice->company_id !== (int) $payment->company_id
            || (int) $invoice->customer_id !== (int) $payment->customer_id
            || (int) $invoice->currency_id !== (int) $payment->currency_id
        ) {
            throw ValidationException::withMessages([
                'allocations' => ['payment_allocation_invoice_mismatch'],
            ]);
        }

        // Standard invoices and Invoice Receipts are customer receivables;
        // LR receipts, Lorry receipts (challans), and credit notes cannot receive payments.
        $payableTypes = [Invoice::TYPE_INVOICE, Invoice::TYPE_INVOICE_RECEIPT];
        if (! in_array($invoice->type, $payableTypes, true) || $invoice->status === Invoice::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'allocations' => ['payment_allocation_invoice_not_payable'],
            ]);
        }
        // HisabKitab feature — on the vanilla side only the bank amounts
        // count toward an invoice's balance; TDS columns are Transport-side.
        $tdsEnabled = ModuleSwitch::lrReceipts((int) $payment->company_id);

        $allocatedByOtherPayments = (int) PaymentAllocation::query()
            ->where('invoice_id', $invoice->id)
            ->where('payment_id', '!=', $payment->id)
            ->selectRaw($tdsEnabled
                ? 'COALESCE(SUM(amount + COALESCE(tds_amount, 0) + COALESCE(other_deduction_amount, 0)), 0) as total'
                : 'COALESCE(SUM(amount), 0) as total')
            ->value('total');
        $available = max(0, (int) $invoice->total - $this->invoiceBalanceUpdater->creditedTotal($invoice) - $allocatedByOtherPayments);

        if (($amount + ($tdsEnabled ? $tdsAmount + $otherDeductionAmount : 0)) > $available) {
            throw ValidationException::withMessages([
                'allocations' => ['payment_allocation_exceeds_invoice_balance'],
            ]);
        }
    }

    private function baseAmounts(Payment $payment, array $allocations): array
    {
        $paymentAmount = (int) $payment->amount;
        $paymentBaseAmount = $payment->base_amount === null
            ? MoneyConversion::toBaseMinor($paymentAmount, (float) $payment->exchange_rate ?: 1)
            : (int) $payment->base_amount;
        $allocatedAmount = (int) collect($allocations)->sum('amount');
        $allocatedBaseAmount = 0;

        return collect($allocations)->values()->map(function (array $allocation, int $index) use ($paymentAmount, $paymentBaseAmount, $allocatedAmount, &$allocatedBaseAmount, $allocations, $payment): array {
            $isLastFullyAllocatedRow = $allocatedAmount === $paymentAmount && $index === count($allocations) - 1;
            $baseAmount = $isLastFullyAllocatedRow
                ? $paymentBaseAmount - $allocatedBaseAmount
                : $this->proportionalAmount($paymentBaseAmount, $allocation['amount'], $paymentAmount);

            $allocatedBaseAmount += $baseAmount;

            $tdsAmount = (int) ($allocation['tds_amount'] ?? 0);
            $baseTdsAmount = $tdsAmount > 0
                ? MoneyConversion::toBaseMinor($tdsAmount, (float) $payment->exchange_rate ?: 1)
                : 0;

            $otherDeductionAmount = (int) ($allocation['other_deduction_amount'] ?? 0);
            $baseOtherDeductionAmount = $otherDeductionAmount > 0
                ? MoneyConversion::toBaseMinor($otherDeductionAmount, (float) $payment->exchange_rate ?: 1)
                : 0;

            return [
                'invoice_id' => $allocation['invoice_id'],
                'amount' => $allocation['amount'],
                'base_amount' => $baseAmount,
                'tds_amount' => $tdsAmount,
                'base_tds_amount' => $baseTdsAmount,
                'other_deduction_amount' => $otherDeductionAmount,
                'base_other_deduction_amount' => $baseOtherDeductionAmount,
            ];
        })->all();
    }

    private function assertCreditRows(array $allocations): void
    {
        if ($allocations === []) {
            throw ValidationException::withMessages([
                'allocations' => ['payment_allocation_required'],
            ]);
        }

        foreach ($allocations as $allocation) {
            if (
                ! isset($allocation['payment_id'], $allocation['invoice_id'], $allocation['amount'])
                || ! $this->isInteger($allocation['payment_id'])
                || ! $this->isInteger($allocation['invoice_id'])
                || ! $this->isInteger($allocation['amount'])
                || (int) $allocation['payment_id'] < 1
                || (int) $allocation['invoice_id'] < 1
                || (int) $allocation['amount'] < 1
            ) {
                throw ValidationException::withMessages([
                    'allocations' => ['payment_allocation_invalid'],
                ]);
            }
        }
    }

    private function isInteger(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }

    /**
     * Calculate floor(baseAmount * allocationAmount / paymentAmount) without
     * overflowing an intermediate product. Every intermediate stays below the
     * payment amount except the bounded final result.
     */
    private function proportionalAmount(int $baseAmount, int $allocationAmount, int $paymentAmount): int
    {
        $whole = intdiv($baseAmount, $paymentAmount) * $allocationAmount;
        $remainder = $baseAmount % $paymentAmount;
        $quotient = 0;
        $modulo = 0;
        $factor = $remainder;
        $multiplier = $allocationAmount;

        while ($multiplier > 0) {
            if ($multiplier % 2 === 1) {
                if ($modulo >= $paymentAmount - $factor) {
                    $quotient++;
                    $modulo -= $paymentAmount - $factor;
                } else {
                    $modulo += $factor;
                }
            }

            if ($factor >= $paymentAmount - $factor) {
                $factor -= $paymentAmount - $factor;
            } else {
                $factor += $factor;
            }

            $multiplier = intdiv($multiplier, 2);
        }

        return $whole + $quotient;
    }
}
