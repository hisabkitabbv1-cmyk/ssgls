<?php

namespace App\Domains\Contacts\Http\Requests;

use App\Support\ValidatesReportingPeriod;
use Illuminate\Foundation\Http\FormRequest;

class CustomerPortalDashboardRequest extends FormRequest
{
    use ValidatesReportingPeriod;

    /**
     * Authentication and portal access are enforced by the route middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->reportingPeriodRules();
    }
}
