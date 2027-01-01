<?php

namespace Modules\LrReceipts\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\LrReceipts\Application\TripStopPlanner;

class JourneyLegResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $routes = app(TripStopPlanner::class);
        $lr = $this->lr;

        return [
            'id' => $this->id,
            'leg_sequence' => $this->leg_sequence,
            'status' => $this->status,
            'active' => $this->active,
            'assigned_at' => $this->assigned_at,
            'dispatched_at' => $this->dispatched_at,
            'ended_at' => $this->ended_at,
            'transfer_reason' => $this->transfer_reason,
            'lr' => $lr ? [
                'id' => $lr->id,
                'number' => $lr->invoice_number,
                'customer' => $lr->customer?->name,
                'customer_id' => $lr->customer_id,
                'consignee' => $lr->consigneeCustomer?->name,
                'from' => $this->from_name ?? $routes->from($lr),
                'to' => $this->to_name ?? $routes->to($lr),
                'packages' => $this->no_of_packages ?? $lr->tr_no_of_articles,
            ] : null,
            'trip_details' => $lr ? [
                'lr_id' => $lr->id,
                'lr_number' => $lr->invoice_number,
                'from_name' => $this->from_name ?? $routes->from($lr),
                'to_name' => $this->to_name ?? $routes->to($lr),
                'no_of_packages' => $this->no_of_packages ?? $lr->tr_no_of_articles,
                'actual_weight' => $this->actual_weight ?? $lr->tr_actual_weight,
                'charged_weight' => $this->charged_weight ?? $lr->tr_charged_weight,
            ] : null,
            'delivery_events' => DeliveryEventResource::collection($this->whenLoaded('deliveryEvents')),
        ];
    }
}
