<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Purchases\Models\Bill;
use App\Domains\Purchases\Models\SupplierPaymentAllocation;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Platform\Audit\Application\AuditRecorder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\LrReceipts\Models\LorryReceiptLrLink;
use Modules\LrReceipts\Models\LrDispatchEntry;
use Modules\LrReceipts\Models\LrDispatchEvent;

// Hisabkitabb v1 — the dispatch board. A stage is never picked by hand; it
// follows the records:
//   Booked      — the LR has no lorry receipt yet
//   In Transit  — it is linked to a lorry receipt
//   Delivered   — an approved POD file is attached to the LR
//   Settled     — the invoice receipt is paid and every linked lorry is paid
// Each change is written to lr_dispatch_events, so the board knows when each
// LR entered its stage.
final class LrDispatchService
{
    /** The stages, in board order. */
    public const STATUSES = ['BOOKED', 'IN_TRANSIT', 'DELIVERED', 'SETTLED'];

    /** A settled LR stays on the board for this many days after it settled. */
    public const SETTLED_WINDOW_DAYS = 30;

    /**
     * Days an LR may sit without a lorry, or in transit without a POD, before the
     * board flags it as needing attention.
     */
    public const ATTENTION_DAYS = 3;

    public function __construct(
        private readonly LrPodService $pods,
        private readonly AuditRecorder $audit,
    ) {}

    /**
     * Bring every LR's stage up to date with the records, recording each change,
     * then return the board: one column per stage, cards in order.
     *
     * @return list<array{status: string, cards: list<array<string, mixed>>}>
     */
    public function board(int $companyId, ?int $actorId = null): array
    {
        $this->sync($companyId, $actorId, 'board.read');

        $entries = LrDispatchEntry::query()
            ->where('company_id', $companyId)
            ->get()
            ->keyBy('invoice_id');

        $lrs = Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->with(['customer:id,name', 'items' => fn ($query) => $query->orderBy('id')])
            ->get()
            ->filter(function (Invoice $lr) use ($entries): bool {
                $entry = $entries->get($lr->id);

                return $entry !== null && ($entry->status !== 'SETTLED' || $this->settledRecently($entry));
            })
            ->values();

        $cards = $this->cards($companyId, $lrs, $entries, $this->facts($companyId));

        return collect(self::STATUSES)
            ->map(fn (string $status): array => [
                'status' => $status,
                'cards' => $cards
                    ->where('status', $status)
                    ->sortBy([['stage_since', 'desc'], ['id', 'asc']])
                    ->values()
                    ->all(),
            ])
            ->all();
    }

    /**
     * Work out each LR's stage from the records, and record each change.
     */
    public function sync(int $companyId, ?int $actorId = null, string $source = 'manual'): int
    {
        return $this->synchronizeFacts($companyId, $this->facts($companyId), $actorId, $source);
    }

    /**
     * Synchronize only the supplied LRs after a related record changes.
     *
     * @param  array<int, int>  $lrIds
     */
    public function syncLrs(int $companyId, array $lrIds, ?int $actorId = null, string $source = 'document.changed'): int
    {
        $lrIds = collect($lrIds)->map(fn ($id): int => (int) $id)->filter()->unique()->values()->all();

        if ($lrIds === []) {
            return 0;
        }

        return $this->synchronizeFacts($companyId, $this->facts($companyId, $lrIds), $actorId, $source);
    }

    /**
     * @param  array<int, array<string, mixed>>  $facts
     */
    private function synchronizeFacts(int $companyId, array $facts, ?int $actorId, string $source): int
    {
        $hasEventMetadata = Schema::hasColumns('lr_dispatch_events', ['actor_id', 'source']);

        DB::transaction(function () use ($companyId, $facts, $actorId, $source, $hasEventMetadata): void {
            foreach ($facts as $lrId => $fact) {
                $stage = $this->stageFor($fact);

                $entry = LrDispatchEntry::query()->where('invoice_id', $lrId)->lockForUpdate()->first();

                if ($entry !== null && $entry->status === $stage) {
                    continue;
                }

                $now = now();
                $event = [
                    'company_id' => $companyId,
                    'invoice_id' => $lrId,
                    'from_status' => $entry?->status,
                    'to_status' => $stage,
                    'changed_at' => $now,
                ];

                if ($hasEventMetadata) {
                    $event['actor_id'] = $actorId;
                    $event['source'] = $source;
                }

                $dispatchEvent = LrDispatchEvent::query()->create($event);

                $lr = Invoice::query()->findOrFail($lrId);
                $actor = $actorId !== null ? User::query()->find($actorId) : null;
                $this->audit->action($lr, 'dispatch_status_changed', [
                    $this->audit->change('dispatch_status', $entry?->status, $stage),
                ], actor: $actorId === null ? ['type' => 'system', 'id' => null, 'name' => 'System'] : [
                    'type' => 'user', 'id' => $actorId, 'name' => $actor?->name ?? "User {$actorId}",
                ], source: $source, occurredAt: $now, dedupeKey: "lr-dispatch-event:{$dispatchEvent->id}");

                LrDispatchEntry::query()->updateOrCreate(
                    ['invoice_id' => $lrId],
                    ['company_id' => $companyId, 'status' => $stage, 'stage_changed_at' => $now],
                );
            }
        });

        return count($facts);
    }

    /**
     * The stage an LR is in, from its facts.
     *
     * @param  array{lorries: list<int>, pod: bool, billed: bool, receipts_unpaid: bool, owners_unpaid: bool}  $fact
     */
    public function stageFor(array $fact): string
    {
        if ($fact['pod'] && $fact['billed'] && ! $fact['receipts_unpaid'] && ! $fact['owners_unpaid']) {
            return 'SETTLED';
        }

        if ($fact['pod']) {
            return 'DELIVERED';
        }

        if ($fact['lorries'] !== []) {
            return 'IN_TRANSIT';
        }

        return 'BOOKED';
    }

    /**
     * The facts each LR's stage depends on, read in batches.
     *
     * @return array<int, array{lorries: list<int>, pod: bool, billed: bool, receipts_unpaid: bool, receipts_overdue: bool, owners_unpaid: bool}>
     */
    private function facts(int $companyId, ?array $onlyLrIds = null): array
    {
        $lrQuery = Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LR_RECEIPT);

        if ($onlyLrIds !== null) {
            $lrQuery->whereIn('id', $onlyLrIds);
        }

        $lrIds = $lrQuery->pluck('id')->all();

        $lorriesByLr = LorryReceiptLrLink::query()
            ->whereIn('lr_invoice_id', $lrIds)
            ->get(['lr_invoice_id', 'lorry_invoice_id'])
            ->groupBy('lr_invoice_id')
            ->map(fn ($rows) => $rows->pluck('lorry_invoice_id')->all());

        $allLorryIds = $lorriesByLr->flatten()->unique()->all();

        $billByLorry = Invoice::query()
            ->whereIn('id', $allLorryIds)
            ->whereNotNull('tr_bill_id')
            ->get(['id', 'tr_bill_id'])
            ->mapWithKeys(fn (Invoice $lorry) => [$lorry->id => (int) $lorry->tr_bill_id]);

        $billDue = Bill::query()
            ->whereIn('id', $billByLorry->values()->all())
            ->get(['id', 'total'])
            ->mapWithKeys(function (Bill $bill): array {
                $paid = (int) SupplierPaymentAllocation::query()->where('bill_id', $bill->id)->sum('amount');

                return [$bill->id => (int) $bill->total - $paid];
            });

        $podStates = $this->pods->reviewStates($lrIds);
        $podLrIds = array_flip($podStates['approved']);
        $pendingPodLrIds = array_flip($podStates['pending']);

        $receiptDueByLr = InvoiceItem::query()
            ->join('invoices as receipts', 'receipts.id', '=', 'invoice_items.invoice_id')
            ->whereIn('invoice_items.source_lr_invoice_id', $lrIds)
            ->where('receipts.type', Invoice::TYPE_INVOICE_RECEIPT)
            ->get(['invoice_items.source_lr_invoice_id', 'receipts.id as receipt_id', 'receipts.due_amount', 'receipts.due_date'])
            ->unique(fn ($row) => $row->source_lr_invoice_id.'-'.$row->receipt_id)
            ->groupBy('source_lr_invoice_id');

        $facts = [];

        foreach ($lrIds as $lrId) {
            $lorries = $lorriesByLr->get($lrId, []);
            $receipts = $receiptDueByLr->get($lrId, collect());

            $facts[$lrId] = [
                'lorries' => $lorries,
                'pod' => isset($podLrIds[$lrId]),
                'pod_pending' => isset($pendingPodLrIds[$lrId]),
                'billed' => $receipts->isNotEmpty(),
                'receipts_unpaid' => $receipts->contains(fn ($row) => (int) $row->due_amount > 0),
                'receipts_overdue' => $receipts->contains(fn ($row) => (int) $row->due_amount > 0
                    && $row->due_date !== null
                    && Carbon::parse($row->due_date)->lt(today())),
                'owners_unpaid' => collect($lorries)->contains(function (int $lorryId) use ($billByLorry, $billDue): bool {
                    $billId = $billByLorry->get($lorryId);

                    // A lorry with no owner bill owes nothing; an unpaid bill is what counts.
                    return $billId !== null && (int) $billDue->get($billId, 0) > 0;
                }),
            ];
        }

        return $facts;
    }

    /**
     * What needs chasing on one LR today, from its stage and its records.
     *
     * @param  array{lorries: list<int>, pod: bool, billed: bool, receipts_unpaid: bool, receipts_overdue: bool, owners_unpaid: bool}|null  $fact
     * @return list<string>
     */
    public function flagsFor(?string $status, int $days, ?array $fact, bool $billed, int $attentionDays = self::ATTENTION_DAYS): array
    {
        $flags = [];

        if ($status === 'BOOKED' && $days >= $attentionDays) {
            $flags[] = 'no_lorry';
        }

        if ($status === 'IN_TRANSIT' && $days >= $attentionDays) {
            $flags[] = ($fact['pod_pending'] ?? false) ? 'pod_review' : 'pod_missing';
        }

        if ($status === 'DELIVERED' && ! $billed) {
            $flags[] = 'not_invoiced';
        }

        if ($fact !== null && $fact['receipts_overdue']) {
            $flags[] = 'invoice_overdue';
        }

        if ($status === 'DELIVERED' && $fact !== null && $fact['lorries'] !== [] && $fact['owners_unpaid']) {
            $flags[] = 'owner_due';
        }

        return $flags;
    }

    /**
     * The payment mode as one of two values. The data spells the mode several
     * ways, so the match is on its words, not its exact text.
     */
    public function paymentMode(?string $mode): ?string
    {
        $words = strtolower(trim((string) $mode));

        if (str_contains($words, 'to pay')) {
            return 'TO_PAY';
        }

        if (str_contains($words, 'billed')) {
            return 'TO_BE_BILLED';
        }

        return null;
    }

    private function settledRecently(LrDispatchEntry $entry, int $days = self::SETTLED_WINDOW_DAYS): bool
    {
        return $entry->stage_changed_at !== null
            && Carbon::parse($entry->stage_changed_at)->gte(now()->subDays($days));
    }

    /**
     * The card for each LR: its route, parties, lorries, billing and POD state.
     *
     * @param  Collection<int, Invoice>  $lrs
     * @param  Collection<int, LrDispatchEntry>  $entries
     * @param  array<int, array<string, mixed>>  $facts
     * @return Collection<int, array<string, mixed>>
     */
    private function cards(int $companyId, $lrs, $entries, array $facts)
    {
        $ids = $lrs->pluck('id')->all();

        $consigneeNames = Customer::query()
            ->whereIn('id', $lrs->pluck('consignee_customer_id')->filter()->all())
            ->pluck('name', 'id');

        $links = LorryReceiptLrLink::query()
            ->whereIn('lr_invoice_id', $ids)
            ->get(['lr_invoice_id', 'lorry_invoice_id']);

        $lorryNos = Invoice::query()
            ->whereIn('id', $links->pluck('lorry_invoice_id')->unique()->all())
            ->pluck('tr_lorry_no', 'id');

        $lorryNumbers = $links
            ->groupBy('lr_invoice_id')
            ->map(fn ($rows) => $rows->map(fn ($row) => $lorryNos->get($row->lorry_invoice_id))->filter()->values()->all());

        $billedOn = InvoiceItem::query()
            ->join('invoices as receipts', 'receipts.id', '=', 'invoice_items.invoice_id')
            ->whereIn('invoice_items.source_lr_invoice_id', $ids)
            ->where('receipts.type', Invoice::TYPE_INVOICE_RECEIPT)
            ->orderBy('receipts.id')
            ->get(['invoice_items.source_lr_invoice_id', 'receipts.invoice_number'])
            ->unique('source_lr_invoice_id')
            ->pluck('invoice_number', 'source_lr_invoice_id');

        $podStates = $this->pods->reviewStates($ids);
        $withPod = array_flip($podStates['approved']);
        $withPendingPod = array_flip($podStates['pending']);

        $attentionDays = self::ATTENTION_DAYS;

        return $lrs->map(function (Invoice $lr) use ($entries, $consigneeNames, $lorryNumbers, $billedOn, $withPod, $withPendingPod, $facts, $attentionDays): array {
            $entry = $entries->get($lr->id);
            $line = $lr->items->first();
            $since = $entry?->stage_changed_at;
            $status = $entry?->status;
            $days = $since ? (int) Carbon::parse($since)->diffInDays(now()) : 0;
            $fact = $facts[$lr->id] ?? null;
            $flags = $this->flagsFor($status, $days, $fact, $billedOn->has($lr->id), $attentionDays);

            return [
                'id' => $lr->id,
                'status' => $status,
                'stage_since' => $since ? Carbon::parse($since)->toDateTimeString() : null,
                'days_in_stage' => $days,
                'flags' => $flags,
                'needs_attention' => $flags !== [],
                'number' => $lr->invoice_number,
                'date' => $lr->invoice_date,
                'from' => $lr->tr_from_name ?: $line?->tr_from_name,
                'to' => $lr->tr_to_name ?: $line?->tr_to_name,
                'consignor' => $lr->customer?->name,
                'consignor_id' => $lr->customer_id,
                'payment_mode' => $this->paymentMode($lr->tr_mode_of_payment),
                'consignee' => $consigneeNames->get($lr->consignee_customer_id),
                'lorry_numbers' => $lorryNumbers->get($lr->id, []),
                'billed_on' => $billedOn->get($lr->id),
                'has_pod' => isset($withPod[$lr->id]),
                'pod_pending' => isset($withPendingPod[$lr->id]),
                'pod_status' => isset($withPod[$lr->id]) ? 'APPROVED' : (isset($withPendingPod[$lr->id]) ? 'PENDING' : 'MISSING'),
                'pod_required' => (bool) $lr->tr_pod_required,
            ];
        });
    }
}
