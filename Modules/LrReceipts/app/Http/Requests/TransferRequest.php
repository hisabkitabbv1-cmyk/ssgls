<?php

namespace Modules\LrReceipts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string'],
            'next_trip_id' => ['nullable', 'integer'],
            'next_destination_stop_id' => ['required_with:next_trip_id', 'nullable', 'integer'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
