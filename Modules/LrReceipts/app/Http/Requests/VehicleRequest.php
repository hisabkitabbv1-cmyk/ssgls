<?php

namespace Modules\LrReceipts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LrReceipts\Models\Vehicle;

class VehicleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['registration_number' => mb_strtoupper(trim((string) $this->input('registration_number')))]);
    }

    public function rules(): array
    {
        return [
            'registration_number' => ['required', 'string', 'max:40', Rule::unique('lr_vehicles', 'registration_number')
                ->where('company_id', (int) $this->header('company'))->ignore($this->route('vehicle'))],
            'vehicle_type' => ['nullable', 'string', 'max:80'],
            'capacity' => ['nullable', 'numeric', 'min:0'],
            'capacity_unit' => ['nullable', 'string', 'max:20'],
            'owner_profile_id' => ['nullable', 'integer'],
            'status' => ['required', Rule::in([Vehicle::STATUS_ACTIVE, Vehicle::STATUS_INACTIVE])],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
