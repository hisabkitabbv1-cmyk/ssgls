<?php

namespace Modules\LrReceipts\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'registration_number' => $this->registration_number,
            'vehicle_type' => $this->vehicle_type,
            'capacity' => $this->capacity,
            'capacity_unit' => $this->capacity_unit,
            'owner_profile_id' => $this->owner_profile_id,
            'owner_name' => $this->whenLoaded('ownerProfile', fn () => $this->ownerProfile?->name),
            'status' => $this->status,
            'notes' => $this->notes,
        ];
    }
}
