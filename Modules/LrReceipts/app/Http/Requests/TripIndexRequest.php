<?php

namespace Modules\LrReceipts\Http\Requests;

use App\Support\ValidatesReportingPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LrReceipts\Application\TripQuery;

class TripIndexRequest extends FormRequest
{
    use ValidatesReportingPeriod;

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
        return array_merge($this->reportingPeriodRules(), [
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['PLANNED', 'DISPATCHED', 'COMPLETED', 'CANCELLED'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'orderByField' => ['nullable', Rule::in(array_keys(TripQuery::SORT_FIELDS))],
            'orderBy' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
    }
}
