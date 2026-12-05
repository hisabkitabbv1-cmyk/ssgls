<?php

namespace Modules\LrReceipts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A proof-of-delivery file. The same file types and size as the purchase
 * attachments; gatekeeping happens in the controller.
 */
class LrPodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20000'],
        ];
    }
}
