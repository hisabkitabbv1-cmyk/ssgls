<?php

namespace Modules\LrReceipts\Http\Requests;

class TripAssignmentRequest extends TripRequest
{
    public function rules(): array
    {
        $rules = array_intersect_key(parent::rules(), array_flip([
            'lr_ids', 'lr_ids.*',
            'trip_details', 'trip_details.*.lr_id', 'trip_details.*.from_name',
            'trip_details.*.to_name', 'trip_details.*.lr_number',
            'trip_details.*.no_of_packages', 'trip_details.*.actual_weight',
            'trip_details.*.charged_weight',
        ]));
        $rules['lr_ids'] = ['required', 'array', 'min:1'];
        $rules['trip_details'] = ['required', 'array', 'min:1'];

        return $rules;
    }
}
