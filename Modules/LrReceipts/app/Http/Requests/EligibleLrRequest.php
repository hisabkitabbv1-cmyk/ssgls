<?php

namespace Modules\LrReceipts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LrReceipts\Application\EligibleLrQuery;

class EligibleLrRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'lr_id' => ['nullable', 'integer', 'min:1'],
            'customer_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in(['BOOKED', 'AWAITING_TRANSFER'])],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'search' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'orderByField' => ['nullable', Rule::in(array_keys(EligibleLrQuery::SORT_FIELDS))],
            'orderBy' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
