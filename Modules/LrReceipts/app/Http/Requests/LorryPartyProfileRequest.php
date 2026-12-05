<?php

namespace Modules\LrReceipts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LorryPartyProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(['owner', 'driver', 'broker'])],
            'name' => ['required', 'string', 'max:255'],
            'customer_id' => ['nullable', 'integer'],
            'code' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'alternate_phone' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'pan_number' => ['nullable', 'string', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:255'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_account_holder_name' => ['nullable', 'string', 'max:255'],
            'bank_account_no' => ['nullable', 'string', 'max:255'],
            'ifsc_code' => ['nullable', 'string', 'max:255'],
            'upi_id' => ['nullable', 'string', 'max:255'],
            'licence_no' => ['nullable', 'string', 'max:255'],
            'licence_date' => ['nullable', 'date'],
            'licence_issued_by' => ['nullable', 'string', 'max:255'],
            'rto_address' => ['nullable', 'string'],
            'valid_up_to' => ['nullable', 'date'],
            'advice_no' => ['nullable', 'string', 'max:255'],
            'advice_date' => ['nullable', 'date'],
            'place' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
