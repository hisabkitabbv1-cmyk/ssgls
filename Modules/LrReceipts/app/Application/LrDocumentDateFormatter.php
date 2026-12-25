<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Sales\Models\Invoice;
use Carbon\Carbon;

/** Format document dates using the company's own date/time preferences. */
final class LrDocumentDateFormatter
{
    public function format(Invoice $document, mixed $date): ?string
    {
        return $this->forCompany((int) $document->company_id, $date);
    }

    public function forCompany(int $companyId, mixed $date): ?string
    {
        if ($date === null || $date === '') {
            return null;
        }

        $format = CompanySetting::getSetting('carbon_date_format', $companyId) ?: 'Y-m-d';
        if (CompanySetting::getSetting('invoice_use_time', $companyId) === 'YES') {
            $format .= ' '.(CompanySetting::getSetting('carbon_time_format', $companyId) ?: 'H:i');
        }

        return Carbon::parse($date)->translatedFormat($format);
    }
}
