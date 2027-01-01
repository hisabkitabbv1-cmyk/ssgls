<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Collection;
use Modules\LrReceipts\Models\TripStop;

class TripStopPlanner
{
    /** @return list<array<string, mixed>> */
    public function suggestions(Collection $lrs): array
    {
        return $lrs->groupBy(function (Invoice $lr): string {
            return mb_strtolower($this->to($lr)).'|'.($lr->consignee_customer_id ?? 0);
        })->values()->map(function (Collection $rows): array {
            /** @var Invoice $first */
            $first = $rows->first();

            return [
                'stop_type' => TripStop::DELIVERY,
                'destination_name' => $this->to($first),
                'address' => null,
                'contact_name' => $first->consigneeCustomer?->name,
                'contact_phone' => $first->consigneeCustomer?->phone,
                'planned_arrival_at' => null,
                'lr_ids' => $rows->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
            ];
        })->all();
    }

    public function originSuggestion(Collection $lrs): ?string
    {
        $origins = $lrs->map(fn (Invoice $lr): string => $this->from($lr))->filter()->unique()->values();

        return $origins->count() === 1 ? $origins->first() : null;
    }

    public function from(Invoice $lr): string
    {
        $line = $lr->relationLoaded('items') ? $lr->items->first() : $lr->items()->first();

        return (string) ($line?->tr_from_name ?: $lr->tr_from_name ?: $lr->tr_from_code ?: '');
    }

    public function to(Invoice $lr): string
    {
        $line = $lr->relationLoaded('items') ? $lr->items->first() : $lr->items()->first();

        return (string) ($line?->tr_to_name ?: $lr->tr_to_name ?: $lr->tr_to_code ?: '');
    }
}
