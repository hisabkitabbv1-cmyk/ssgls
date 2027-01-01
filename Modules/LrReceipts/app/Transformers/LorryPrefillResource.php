<?php

namespace Modules\LrReceipts\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LorryPrefillResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $trip = $this->resource;
        $owner = $trip->vehicle?->ownerProfile;
        $driver = $trip->driverProfile;
        $lastStop = $trip->stops->last();

        return [
            'lr_trip_id' => $trip->id,
            'customer_id' => $owner?->customer_id ?: $driver?->customer_id,
            'tr_owner_profile_id' => $owner?->id,
            'tr_owner_name' => $owner?->name,
            'tr_owner_phone' => $owner?->phone,
            'tr_owner_address' => $owner?->address,
            'tr_driver_profile_id' => $driver?->id,
            'tr_driver_name' => $trip->driver_name,
            'tr_driver_phone' => $trip->driver_phone,
            'tr_driver_licence_no' => $trip->driver_licence_no,
            'tr_lorry_no' => $trip->vehicle_registration_number,
            'tr_truck_no' => $trip->vehicle_registration_number,
            'tr_from_name' => $trip->origin_name,
            'tr_to_name' => $lastStop?->destination_name,
            'tr_received_no_bilties' => $trip->legs->pluck('lr.invoice_number')->unique()->implode(', '),
        ];
    }
}
