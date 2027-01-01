<?php

namespace Modules\LrReceipts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LrReceipts\Models\TripStop;

class TripRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'driver_profile_id' => ['nullable', 'integer'],
            'owner_profile_id' => ['nullable', 'integer'],
            'broker_profile_id' => ['nullable', 'integer'],
            'paid_to_profile_id' => ['required', 'integer'],
            'lorry_hire_amount' => ['required', 'integer', 'min:0'],
            'advance_amount' => ['required', 'integer', 'min:0', 'lte:lorry_hire_amount'],
            'final_amount_paid' => ['nullable', 'integer', 'min:0'],
            'selected_device_id' => ['nullable', 'integer'],
            'origin_name' => ['nullable', 'string', 'max:255'],
            'origin_address' => ['nullable', 'string'],
            'lr_ids' => ['present', 'array'],
            'lr_ids.*' => ['integer', 'distinct'],
            'trip_details' => ['sometimes', 'array'],
            'trip_details.*.lr_id' => ['required', 'integer', 'distinct'],
            'trip_details.*.from_name' => ['nullable', 'string', 'max:255'],
            'trip_details.*.to_name' => ['required', 'string', 'max:255'],
            'trip_details.*.lr_number' => ['nullable', 'string', 'max:255'],
            'trip_details.*.no_of_packages' => ['nullable', 'string', 'max:255'],
            'trip_details.*.actual_weight' => ['nullable', 'string', 'max:255'],
            'trip_details.*.charged_weight' => ['nullable', 'string', 'max:255'],
            'stops' => ['sometimes', 'array'],
            'stops.*.stop_type' => ['required', Rule::in([TripStop::DELIVERY, TripStop::TRANSFER])],
            'stops.*.destination_name' => ['required', 'string', 'max:255'],
            'stops.*.address' => ['nullable', 'string'],
            'stops.*.contact_name' => ['nullable', 'string', 'max:255'],
            'stops.*.contact_phone' => ['nullable', 'string', 'max:40'],
            'stops.*.planned_arrival_at' => ['nullable', 'date'],
            'stops.*.lr_ids' => ['required', 'array', 'min:1'],
            'stops.*.lr_ids.*' => ['integer', 'distinct'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
