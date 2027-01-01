<?php

namespace Modules\LrReceipts\Http\Controllers;

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Money\Models\Currency;
use App\Platform\Http\Controller;
use App\Platform\Pdf\Facades\Pdf;
use App\Platform\Pdf\Rendering\PdfPageSetup;
use Illuminate\Http\Request;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Application\TripFinanceQuery;
use Modules\LrReceipts\Models\Trip;
use Modules\LrReceipts\Support\Abilities;
use Modules\LrReceipts\Transformers\TripFinanceResource;

class TripFinanceReportController extends Controller
{
    public function __invoke(Request $request, int $trip, TripFinanceQuery $query)
    {
        $abilities = [Abilities::VIEW_TRANSPORT_REVENUE, Abilities::VIEW_TRANSPORT_COSTS, Abilities::VIEW_TRANSPORT_PROFITABILITY];
        $allowed = collect($abilities)->contains(fn (string $ability): bool => $request->user()->can(Registry::abilityId(Abilities::SLUG, $ability)));
        abort_unless($allowed, 403);

        $trip = Trip::query()->forCompany((int) $request->header('company'))->findOrFail($trip);
        $finance = (new TripFinanceResource($query->detail($trip)))->toArray($request);
        $company = Company::query()->findOrFail($trip->company_id);
        $currency = Currency::query()->findOrFail(CompanySetting::getSetting('currency', $company->id));

        view()->share([
            'company' => $company,
            'logo' => $company->logo_path,
            'from_date' => "Trip {$trip->trip_number}",
            'to_date' => now()->toDateString(),
            'currency' => $currency,
            'trip' => $trip,
            'finance' => $finance,
        ]);

        return Pdf::loadView('lr-receipts::pdf.reports.trip-finance', [], PdfPageSetup::forReports())
            ->download("{$trip->trip_number}-finance-report.pdf");
    }
}
