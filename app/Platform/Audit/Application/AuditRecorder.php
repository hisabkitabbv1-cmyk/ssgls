<?php

namespace App\Platform\Audit\Application;

use App\Platform\Audit\Models\AuditEvent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class AuditRecorder
{
    public function __construct(
        private readonly AuditContext $context,
        private readonly AuditDiff $diff,
    ) {}

    /** @param array<string, mixed> $snapshot */
    public function created(Model $subject, array $snapshot, array $metadata = [], string $action = 'created', ?string $dedupeKey = null, ?string $source = null): AuditEvent
    {
        return $this->record($subject, $action, $this->diff->between([], $snapshot), $metadata, source: $source, dedupeKey: $dedupeKey);
    }

    /** @param array<string, mixed> $before
     * @param  array<string, mixed>  $after
     */
    public function updated(Model $subject, array $before, array $after, array $metadata = [], string $action = 'updated'): ?AuditEvent
    {
        $changes = $this->diff->between($before, $after);

        return $changes === [] ? null : $this->record($subject, $action, $changes, $metadata);
    }

    /** @param array<string, mixed> $snapshot */
    public function deleted(Model $subject, array $snapshot, array $metadata = []): AuditEvent
    {
        return $this->record($subject, 'deleted', $this->diff->between($snapshot, []), $metadata);
    }

    /** @return array{path: string, field: string, label: string, kind: string, from: mixed, to: mixed, currency_id: null} */
    public function change(string $field, mixed $from, mixed $to, string $kind = 'text', ?string $label = null): array
    {
        return [
            'path' => $field,
            'field' => $field,
            'label' => $label ?? "audit.fields.{$field}",
            'kind' => $kind,
            'from' => $from,
            'to' => $to,
            'currency_id' => null,
        ];
    }

    /** @param list<array<string, mixed>> $changes
     * @param  array<string, mixed>  $metadata
     * @param  array{type: string, id: int|null, name: string|null}|null  $actor
     */
    public function action(
        Model $subject,
        string $action,
        array $changes = [],
        array $metadata = [],
        ?string $source = null,
        ?CarbonInterface $occurredAt = null,
        ?array $actor = null,
        ?string $dedupeKey = null,
    ): AuditEvent {
        return $this->record($subject, $action, $changes, $metadata, $source, $occurredAt, $actor, $dedupeKey);
    }

    /** @param list<array<string, mixed>> $changes
     * @param  array<string, mixed>  $metadata
     * @param  array{type: string, id: int|null, name: string|null}|null  $actor
     */
    private function record(
        Model $subject,
        string $action,
        array $changes,
        array $metadata,
        ?string $source = null,
        ?CarbonInterface $occurredAt = null,
        ?array $actor = null,
        ?string $dedupeKey = null,
    ): AuditEvent {
        if ($dedupeKey !== null) {
            $existing = AuditEvent::query()->where('dedupe_key', $dedupeKey)->first();
            if ($existing !== null) {
                return $existing;
            }
        }

        $actor ??= $this->context->actor();

        return AuditEvent::query()->create([
            'company_id' => (int) $subject->getAttribute('company_id'),
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => (int) $subject->getKey(),
            'subject_number' => $subject->getAttribute('invoice_number')
                ?? $subject->getAttribute('payment_number')
                ?? $subject->getAttribute('bill_number')
                ?? $subject->getAttribute('number'),
            'actor_type' => $actor['type'],
            'actor_id' => $actor['id'],
            'actor_name' => $actor['name'],
            'action' => $action,
            'source' => $source ?? $this->context->source(),
            'correlation_id' => $this->context->correlationId(),
            'dedupe_key' => $dedupeKey,
            'changes' => $changes,
            'metadata' => $metadata === [] ? null : $metadata,
            'occurred_at' => $occurredAt ?? now(),
        ]);
    }
}
