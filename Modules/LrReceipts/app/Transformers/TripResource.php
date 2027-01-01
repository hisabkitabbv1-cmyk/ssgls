<?php

namespace Modules\LrReceipts\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Support\Abilities;

class TripResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $canViewCosts = (bool) $user?->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_COSTS));
        $canViewTracking = (bool) $user?->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_TRACKING));

        return [
            'id' => $this->id,
            'trip_number' => $this->trip_number,
            'hisabkitabb_available' => collect([Abilities::VIEW_TRANSPORT_REVENUE, Abilities::VIEW_TRANSPORT_COSTS, Abilities::VIEW_TRANSPORT_PROFITABILITY])
                ->contains(fn (string $ability): bool => (bool) $user?->can(Registry::abilityId(Abilities::SLUG, $ability))),
            'can_view_tracking' => $canViewTracking,
            'status' => $this->status,
            'tracking_status' => $canViewTracking ? $this->tracking_status : null,
            'route' => $this->whenLoaded('legs', fn (): array => $this->resolveRoute()),
            'vehicle_id' => $this->vehicle_id,
            'vehicle_registration_number' => $this->vehicle_registration_number,
            'vehicle_type' => $this->vehicle_type,
            'driver_profile_id' => $this->driver_profile_id,
            'driver_name' => $this->driver_name,
            'driver_phone' => $this->driver_phone,
            'driver_licence_no' => $this->driver_licence_no,
            'selected_device_id' => $this->selected_device_id,
            'selected_device' => $this->whenLoaded('selectedDevice', fn () => $this->selectedDevice ? [
                'id' => $this->selectedDevice->id,
                'label' => $this->selectedDevice->label,
                'last_position_at' => $this->selectedDevice->last_position_at,
            ] : null),
            'origin_name' => $this->origin_name,
            'origin_address' => $this->origin_address,
            'planned_dispatch_at' => $this->planned_dispatch_at,
            'dispatched_at' => $this->dispatched_at,
            'completed_at' => $this->completed_at,
            'cancelled_at' => $this->cancelled_at,
            'cancellation_reason' => $this->cancellation_reason,
            'lorry_receipt_id' => $this->lorry_invoice_id,
            'lorry_receipt_number' => $this->whenLoaded('lorryReceipt', fn () => $this->lorryReceipt?->invoice_number),
            'transporter_document_status' => $this->lorry_invoice_id ? 'DUE' : 'NO_LORRY_RECEIPT',
            'stops' => TripStopResource::collection($this->whenLoaded('stops')),
            'legs_count' => $this->whenCounted('legs'),
            'active_legs_count' => $this->whenCounted('activeLegs'),
            'stops_count' => $this->whenCounted('stops'),
            'expenses' => $this->whenLoaded('expenses', fn () => $this->expenses->map(fn ($expense): array => [
                'id' => $expense->id,
                'category' => $expense->category,
                'amount' => $canViewCosts ? $expense->amount : null,
                'expense_date' => $expense->expense_date,
                'notes' => $expense->notes,
            ])),
        ];
    }

    /** @return array{from: ?string, to: ?string} */
    private function resolveRoute(): array
    {
        $legs = ($this->relationLoaded('activeLegs') && $this->activeLegs->isNotEmpty())
            ? $this->activeLegs
            : $this->legs;
        $ordered = $legs->sortBy('id')->values();
        $firstStation = fn ($leg): ?string => $leg->from_name
            ?: ($leg->lr?->tr_from_name ?: ($leg->lr?->relationLoaded('items') ? $leg->lr->items->first()?->tr_from_name : null));
        $lastStation = fn ($leg): ?string => $leg->to_name
            ?: ($leg->lr?->tr_to_name ?: ($leg->lr?->relationLoaded('items') ? $leg->lr->items->first()?->tr_to_name : null));

        return [
            'from' => $ordered->map($firstStation)->filter()->first() ?: $this->origin_name,
            'to' => $ordered->reverse()->map($lastStation)->filter()->first(),
        ];
    }
}
