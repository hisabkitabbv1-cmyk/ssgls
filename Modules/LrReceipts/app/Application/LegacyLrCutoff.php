<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Carbon;

final class LegacyLrCutoff
{
    public const DATE = '2026-12-26';

    public static function includes(Invoice $lr): bool
    {
        return $lr->invoice_date !== null
            && Carbon::parse($lr->invoice_date)->toDateString() <= self::DATE;
    }
}
