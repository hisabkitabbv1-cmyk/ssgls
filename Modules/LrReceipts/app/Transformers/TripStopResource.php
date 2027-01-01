<?php

namespace Modules\LrReceipts\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripStopResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sequence' => $this->sequence,
            'stop_type' => $this->stop_type,
            'destination_name' => $this->destination_name,
            'address' => $this->address,
            'contact_name' => $this->contact_name,
            'contact_phone' => $this->contact_phone,
            'planned_arrival_at' => $this->planned_arrival_at,
            'arrived_at' => $this->arrived_at,
            'completed_at' => $this->completed_at,
            'status' => $this->status,
            'legs' => JourneyLegResource::collection($this->whenLoaded('legs')),
        ];
    }
}
