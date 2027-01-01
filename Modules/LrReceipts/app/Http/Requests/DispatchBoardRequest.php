<?php

namespace Modules\LrReceipts\Http\Requests;

use App\Support\ValidatesReportingPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LrReceipts\Application\DispatchBoardQuery;

class DispatchBoardRequest extends FormRequest
{
    use ValidatesReportingPeriod;

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return array_merge($this->reportingPeriodRules(), [
            'all_dates' => ['nullable', 'boolean'],
            'include_closed' => ['nullable', 'boolean'],
            'exceptions' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:255'],
            'dispatch_status' => ['nullable', Rule::in(['BOOKED', 'IN_TRANSIT', 'DELIVERED', 'SETTLED'])],
            'customer_id' => ['nullable', 'integer', 'min:1'],
            'vehicle' => ['nullable', 'string', 'max:255'],
            'route' => ['nullable', 'string', 'max:255'],
            'trip_id' => ['nullable', 'integer', 'min:1'],
            'pod_status' => ['nullable', Rule::in(['MISSING', 'PENDING', 'APPROVED', 'REJECTED'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
            'orderByField' => ['nullable', Rule::in(array_keys(DispatchBoardQuery::SORT_FIELDS))],
            'orderBy' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }
}
