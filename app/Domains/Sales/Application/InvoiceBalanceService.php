<?php

// HisabKitab feature — this file carries HisabKitab changes.

namespace App\Domains\Sales\Application;

use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Events\InvoicePaid;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Audit\Application\AuditRecorder;
use App\Platform\Audit\Application\AuditSnapshot;
use App\Support\MoneyConversion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoiceBalanceService
{
    public function __construct(
        private readonly AuditRecorder $audit,
        private readonly AuditSnapshot $auditSnapshots,
    ) {}

    public function allocatedTotal(Invoice $invoice): int
    {
        return (int) $invoice->allocations()
            ->selectRaw('COALESCE(SUM(amount + COALESCE(tds_amount, 0) + COALESCE(other_deduction_amount, 0)), 0) as total')
            ->value('total');
    }

    public function creditedTotal(Invoice $invoice): int
    {
        return -(int) $invoice->creditNotes()->sum('total');
    }

    /**
     * Recalculate an invoice exclusively from durable credits and payment
     * allocations. Callers that change allocations must hold the invoice lock.
     */
    public function recalculate(Invoice $invoice, ?int $sourcePaymentId = null): void
    {
        $auditBefore = $this->auditSnapshots->state($invoice);
        $allocated = $this->allocatedTotal($invoice);
        $credited = $this->creditedTotal($invoice);
        $due = max(0, (int) $invoice->total - $allocated - $credited);

        $invoice->due_amount = $due;
        $invoice->base_due_amount = MoneyConversion::toBaseMinor($due, $invoice->exchange_rate);

        if ($due === 0) {
            // Nothing left outstanding, so the document closes out on both
            // axes at once.
            $invoice->forceFill([
                'status' => Invoice::STATUS_COMPLETED,
                'paid_status' => Invoice::STATUS_PAID,
            ]);
            $invoice->overdue = false;
        } else {
            $invoice->status = $invoice->getPreviousStatus();
            $invoice->paid_status = $allocated > 0
                ? Invoice::STATUS_PARTIALLY_PAID
                : Invoice::STATUS_UNPAID;
        }

        $newlyPaid = $invoice->paid_status === Invoice::STATUS_PAID
            && $invoice->getOriginal('paid_status') !== Invoice::STATUS_PAID
            && ! $invoice->isCreditNote()
            && (int) $invoice->total > 0;

        $invoice->save();
        $this->audit->updated(
            $invoice,
            $auditBefore,
            $this->auditSnapshots->state($invoice),
            $sourcePaymentId !== null ? ['source_payment_id' => $sourcePaymentId] : [],
            'balance_recalculated',
        );

        if ($newlyPaid) {
            $actor = Auth::user();
            $actorId = $actor instanceof User ? (int) $actor->getKey() : null;
            DB::afterCommit(fn () => InvoicePaid::dispatch(
                (int) $invoice->id,
                (int) $invoice->company_id,
                $actorId,
                $sourcePaymentId,
            ));
        }
    }
}
