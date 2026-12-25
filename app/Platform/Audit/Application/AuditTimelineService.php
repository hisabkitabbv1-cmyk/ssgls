<?php

namespace App\Platform\Audit\Application;

use App\Domains\Money\Models\Currency;
use App\Platform\Audit\Models\AuditEvent;
use Illuminate\Database\Eloquent\Model;

class AuditTimelineService
{
    /** @return array{data: list<array<string, mixed>>, next_cursor: string|null} */
    public function forSubject(Model $subject, ?string $cursor = null, int $perPage = 25): array
    {
        $perPage = max(1, min(50, $perPage));
        $events = AuditEvent::query()
            ->where('company_id', (int) $subject->getAttribute('company_id'))
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', (int) $subject->getKey())
            ->when($cursor !== null && ctype_digit($cursor), fn ($query) => $query->where('id', '<', (int) $cursor))
            ->orderByDesc('id')
            ->limit($perPage + 1)
            ->get();

        $next = $events->count() > $perPage ? (string) $events->get($perPage - 1)->id : null;
        $events = $events->take($perPage)->values();
        $currencies = Currency::query()->whereIn('id', $events->pluck('changes')->flatten(1)->pluck('currency_id')->filter()->unique())
            ->get()->keyBy('id');

        return [
            'data' => $events->map(fn (AuditEvent $event): array => [
                'id' => (int) $event->id,
                'action' => $event->action,
                'actor' => [
                    'type' => $event->actor_type,
                    'id' => $event->actor_id !== null ? (int) $event->actor_id : null,
                    'name' => $event->actor_name,
                ],
                'source' => $event->source,
                'subject_number' => $event->subject_number,
                'changes' => collect($event->changes ?? [])->map(function (array $change) use ($currencies): array {
                    $currency = isset($change['currency_id']) ? $currencies->get($change['currency_id']) : null;
                    $change['currency'] = $currency?->only(['id', 'name', 'code', 'symbol', 'precision', 'thousand_separator', 'decimal_separator', 'swap_currency_symbol']);

                    return $change;
                })->values()->all(),
                'metadata' => $event->metadata ?? (object) [],
                'occurred_at' => $event->occurred_at?->toISOString(),
            ])->values()->all(),
            'next_cursor' => $next,
        ];
    }
}
