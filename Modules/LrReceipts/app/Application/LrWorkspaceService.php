<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Money\Models\Currency;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Audit\Application\AuditRecorder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\LrReceipts\Events\LrFollowUpAssigned;
use Modules\LrReceipts\Models\LorryReceiptLrLink;
use Modules\LrReceipts\Models\LrDispatchEvent;
use Modules\LrReceipts\Models\LrDispatchFollowup;

/** Operational and trip views over authoritative dispatch stages. */
final class LrWorkspaceService
{
    public function __construct(
        private readonly LrDispatchService $dispatch,
        private readonly LrDocumentDateFormatter $dates,
        private readonly AuditRecorder $audit,
    ) {}

    public function workspace(int $companyId, ?int $actorId = null, ?string $dateFrom = null, ?string $dateTo = null, array $capabilities = []): array
    {
        $capabilities = $this->capabilities($capabilities);
        $columns = $this->dispatch->board($companyId, $actorId);
        if ($dateFrom || $dateTo) {
            $columns = array_map(fn (array $column): array => [
                'status' => $column['status'],
                'cards' => collect($column['cards'])->filter(fn (array $card): bool => (! $dateFrom || $card['date'] >= $dateFrom)
                    && (! $dateTo || $card['date'] <= $dateTo))->values()->all(),
            ], $columns);
        }

        $cards = collect($columns)->flatMap(fn (array $column): array => $column['cards']);
        $lrIds = $cards->pluck('id')->all();
        $links = LorryReceiptLrLink::query()->whereIn('lr_invoice_id', $lrIds)->get()->groupBy('lr_invoice_id');
        $followups = LrDispatchFollowup::query()->whereIn('invoice_id', $lrIds)->get()->keyBy('invoice_id');
        $cards = $cards->map(fn (array $card): array => $this->operationalCard(
            $card,
            $links->get($card['id'], collect()),
            $followups->get($card['id']),
            $companyId,
        ))->values();

        $byId = $cards->keyBy('id');
        $columns = array_map(fn (array $column): array => [
            'status' => $column['status'],
            'cards' => collect($column['cards'])->map(fn (array $card): array => $byId->get($card['id']))->values()->all(),
        ], $columns);

        return [
            'columns' => $columns,
            'summary' => $this->summary($companyId, $cards),
            'trips' => $this->trips($companyId, $cards, $dateFrom, $dateTo),
            'period' => [
                'from' => $this->dates->forCompany($companyId, $dateFrom),
                'to' => $this->dates->forCompany($companyId, $dateTo),
            ],
            'currency' => $this->currency($companyId),
            'capabilities' => $capabilities,
        ];
    }

    public function detail(Invoice $lr, ?int $actorId = null, array $capabilities = []): array
    {
        $capabilities = $this->capabilities($capabilities);
        $this->dispatch->syncLrs((int) $lr->company_id, [(int) $lr->id], $actorId, 'workspace.detail');
        $workspace = $this->workspace((int) $lr->company_id, $actorId, capabilities: $capabilities);
        $card = collect($workspace['columns'])->flatMap(fn (array $column): array => $column['cards'])->firstWhere('id', $lr->id);
        $events = LrDispatchEvent::query()->where('invoice_id', $lr->id)->orderBy('changed_at')->orderBy('id')->get();
        $actors = User::query()->whereIn('id', $events->pluck('actor_id')->filter()->unique())->pluck('name', 'id');

        return [
            'card' => $card,
            'timeline' => $events->map(fn (LrDispatchEvent $event): array => [
                'id' => $event->id,
                'from_status' => $event->from_status,
                'to_status' => $event->to_status,
                'changed_at' => $event->changed_at?->toDateTimeString(),
                'source' => $event->source,
                'actor' => $event->actor_id ? $actors->get($event->actor_id) : null,
            ])->values()->all(),
            'follow_up' => LrDispatchFollowup::query()->where('invoice_id', $lr->id)->first(),
            'assignees' => $capabilities['manage_dispatch'] ? $lr->company->users()->orderBy('name')->get(['users.id', 'users.name'])->map(
                fn (User $user): array => ['id' => $user->id, 'name' => $user->name],
            )->values()->all() : [],
        ];
    }

    public function saveFollowUp(Invoice $lr, array $attributes, int $actorId): LrDispatchFollowup
    {
        $previous = LrDispatchFollowup::query()->where('invoice_id', $lr->id)->first();
        $previousAssignee = $previous?->assigned_to;
        $assignedTo = isset($attributes['assigned_to']) ? (int) $attributes['assigned_to'] : null;

        $followUp = DB::transaction(function () use ($lr, $attributes, $previous, $assignedTo): LrDispatchFollowup {
            $followUp = LrDispatchFollowup::query()->updateOrCreate(
                ['invoice_id' => $lr->id],
                [
                    'company_id' => $lr->company_id,
                    'assigned_to' => $assignedTo,
                    'due_date' => $attributes['due_date'] ?? null,
                    'notes' => $attributes['notes'] ?? null,
                    'resolved_at' => ($attributes['resolved'] ?? false) ? now() : null,
                ],
            );

            $changes = [];
            foreach (['assigned_to', 'due_date', 'notes', 'resolved_at'] as $field) {
                $before = $previous?->getAttribute($field);
                $after = $followUp->getAttribute($field);
                $before = $before instanceof \DateTimeInterface ? $before->format('Y-m-d H:i:s') : $before;
                $after = $after instanceof \DateTimeInterface ? $after->format('Y-m-d H:i:s') : $after;

                if ((string) $before !== (string) $after) {
                    $changes[] = $this->audit->change($field, $before, $after);
                }
            }

            if ($changes !== []) {
                $this->audit->action($lr, $previous === null ? 'follow_up_assigned' : 'follow_up_updated', $changes);
            }

            return $followUp;
        });

        if ($assignedTo !== null && $assignedTo !== ($previousAssignee !== null ? (int) $previousAssignee : null) && $assignedTo !== $actorId) {
            DB::afterCommit(fn () => LrFollowUpAssigned::dispatch((int) $lr->id, (int) $lr->company_id, $assignedTo, $actorId));
        }

        return $followUp;
    }

    private function capabilities(array $overrides): array
    {
        return array_merge([
            'manage_dispatch' => true,
            'view_tracking' => true,
            'manage_pod' => true,
            'review_pod' => true,
            'view_documents' => true,
            'view_invoice_receipts' => true,
            'view_lorry_receipts' => true,
            'create_documents' => true,
            'create_invoice_receipts' => true,
            'create_lorry_receipts' => true,
            'edit_documents' => true,
            'view_revenue' => true,
            'view_costs' => true,
            'view_profitability' => true,
            'view_financials' => true,
            'view_bills' => true,
            'record_customer_payments' => true,
            'record_owner_payments' => true,
        ], $overrides);
    }

    private function operationalCard(array $card, Collection $links, ?LrDispatchFollowup $followup, int $companyId): array
    {
        $followupOverdue = $followup && ! $followup->resolved_at && $followup->due_date && $followup->due_date->lt(today());
        $flags = array_values(array_unique([
            ...array_diff($card['flags'], ['invoice_overdue', 'owner_due']),
            ...($followupOverdue ? ['follow_up_overdue'] : []),
        ]));
        $lrId = (int) $card['id'];

        return [
            ...$card,
            'formatted_date' => $this->dates->forCompany($companyId, $card['date']),
            'flags' => $flags,
            'needs_attention' => $flags !== [],
            'follow_up' => $followup ? [
                ...$followup->toArray(),
                'formatted_due_date' => $this->dates->forCompany($companyId, $followup->due_date),
            ] : null,
            'lorry_ids' => $links->pluck('lorry_invoice_id')->values()->all(),
            'links' => ['related' => "/admin/modules/lr-receipts/dispatch-board/{$lrId}/related-documents"],
        ];
    }

    private function summary(int $companyId, Collection $cards): array
    {
        return [
            'attention_sla_days' => LrDispatchService::ATTENTION_DAYS,
            'settled_window_days' => LrDispatchService::SETTLED_WINDOW_DAYS,
            'total_lrs' => $cards->count(),
            'booked' => $cards->where('status', 'BOOKED')->count(),
            'in_transit' => $cards->where('status', 'IN_TRANSIT')->count(),
            'delivered' => $cards->where('status', 'DELIVERED')->count(),
            'settled' => $cards->where('status', 'SETTLED')->count(),
            'attention' => $cards->where('needs_attention', true)->count(),
            'pod_missing' => $cards->filter(fn (array $card): bool => in_array('pod_missing', $card['flags'], true))->count(),
            'pod_review' => $cards->where('pod_pending', true)->count(),
            'not_invoiced' => $cards->filter(fn (array $card): bool => $card['billed_on'] === null)->count(),
        ];
    }

    private function trips(int $companyId, Collection $cards, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $lorries = Invoice::query()->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)
            ->when($dateFrom, fn ($query) => $query->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('invoice_date', '<=', $dateTo))->orderByDesc('invoice_date')->orderByDesc('id')->get();

        return $lorries->map(function (Invoice $lorry) use ($cards): array {
            $related = $cards->filter(fn (array $card): bool => in_array($lorry->id, $card['lorry_ids'], true))->values();
            $status = match (true) {
                $related->isEmpty() => 'BOOKED',
                $related->every(fn (array $card): bool => $card['status'] === 'SETTLED') => 'SETTLED',
                $related->every(fn (array $card): bool => $card['has_pod']) => 'DELIVERED',
                default => 'IN_TRANSIT',
            };

            return [
                'id' => $lorry->id,
                'number' => $lorry->invoice_number,
                'date' => $lorry->invoice_date,
                'formatted_date' => $this->dates->format($lorry, $lorry->invoice_date),
                'lorry_no' => $lorry->tr_lorry_no,
                'driver' => $lorry->tr_driver_name,
                'owner' => $lorry->tr_owner_name,
                'status' => $status,
                'lr_count' => $related->count(),
                'pod_count' => $related->where('has_pod', true)->count(),
                'pod_pending_count' => $related->where('pod_pending', true)->count(),
                'attention' => $related->where('needs_attention', true)->count(),
                'lrs' => $related->map(fn (array $card): array => [
                    'id' => $card['id'], 'number' => $card['number'], 'from' => $card['from'],
                    'to' => $card['to'], 'has_pod' => $card['has_pod'], 'pod_pending' => $card['pod_pending'], 'status' => $card['status'],
                ])->values()->all(),
                'view_url' => "/admin/lorry-receipts/{$lorry->id}/view",
            ];
        })->values()->all();
    }

    private function currency(int $companyId): string
    {
        $currencyId = CompanySetting::getSetting('currency', $companyId);

        return Currency::query()->whereKey($currencyId)->value('code') ?: 'INR';
    }
}
