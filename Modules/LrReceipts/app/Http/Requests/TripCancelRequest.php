<?php

namespace Modules\LrReceipts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TripCancelRequest extends FormRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string']];
    }

    public function authorize(): bool
    {
        return true;
    }
}
