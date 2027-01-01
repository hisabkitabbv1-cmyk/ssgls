<?php

namespace Modules\LrReceipts\Http\Requests;

class TripStopsRequest extends TripRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        return array_intersect_key($rules, array_flip(['lr_ids', 'lr_ids.*', 'stops', 'stops.*.stop_type', 'stops.*.destination_name', 'stops.*.address', 'stops.*.contact_name', 'stops.*.contact_phone', 'stops.*.planned_arrival_at', 'stops.*.lr_ids', 'stops.*.lr_ids.*']));
    }
}
