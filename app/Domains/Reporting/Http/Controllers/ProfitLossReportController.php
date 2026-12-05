<?php

// HisabKitab feature — this file carries HisabKitab changes.

namespace App\Domains\Reporting\Http\Controllers;

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Money\Models\Currency;
use App\Domains\Purchases\Models\Expense;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Reporting\Queries\PurchasesQuery;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Http\Controller;
use App\Platform\Pdf\Facades\Pdf;
use App\Platform\Pdf\Rendering\PdfPageSetup;
use App\Platform\Pdf\Rendering\PdfTemplateUtils;
use App\Support\Modules\ModuleSwitch;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Silber\Bouncer\BouncerFacade;

/**
 * Income against expenses and supplier payments over a period.
 *
 * HisabKitab feature — the income side follows the master switch. With the
 * module off, this is upstream InvoiceShelf: income is what was actually
 * received in the window (payments), so an unpaid invoice contributes nothing.
 * With the module on, sales are the Invoices and Invoice Receipts (net of
 * Credit Notes) billed by document date, so income is billed instead. The
 * other side is direct spending rolled up per category plus net supplier
 * payments (including advances) over the same window. The two figures are
 * handed over side by side and the template subtracts one from the other.
 */
class ProfitLossReportController extends Controller
{
    /**
     * Render the report for the company the hash names.
     *
     * @param  string  $hash
     */
    public function __invoke(Request $request, $hash)
    {
        $company = $this->reportedCompany($hash);

        App::setLocale(CompanySetting::getSetting('language', $company->id));

        $window = $request->only(['from_date', 'to_date']);

        // HisabKitab feature — with the module off, upstream's received money
        // runs untouched; with it on, income is the billed sales documents.
        $income = ModuleSwitch::lrReceipts()
            ? Invoice::query()
                ->whereCompanyId($company->id)
                ->whereIn('type', [
                    Invoice::TYPE_INVOICE,
                    Invoice::TYPE_INVOICE_RECEIPT,
                    Invoice::TYPE_CREDIT_NOTE,
                ])
                ->applyFilters($window)
                ->sum('base_total')
            : Payment::query()
                ->whereCompanyId($company->id)
                ->applyFilters($window)
                ->sum('base_amount');

        $spending = Expense::query()
            ->with('category')
            ->whereCompanyId($company->id)
            ->applyFilters($window)
            ->expensesAttributes()
            ->get();

        $cash = app(PurchasesQuery::class)->cash(
            $company->id,
            $window['from_date'] ?? null,
            $window['to_date'] ?? null,
        );

        foreach (['supplier_payments' => 1, 'supplier_refunds' => -1] as $key => $sign) {
            if ($cash[$key]) {
                $spending->push((object) [
                    'category' => (object) ['name' => __('pdf_'.$key.'_label')],
                    'total_amount' => $cash[$key] * $sign,
                ]);
            }
        }

        view()->share([
            'income' => $income,
            'expenseCategories' => $spending,
            'totalExpense' => $spending->sum('total_amount'),
        ] + $this->pageChrome($request, $company));

        return $this->emit($request, 'profit-loss');
    }

    /**
     * The company named by the hash, once the caller has been let through.
     *
     * Nothing upstream tells Bouncer which company to weigh abilities against:
     * these links carry no company header, and the report ability is stored
     * per company, so the unscoped check matched nothing and every report
     * answered 403. Pointing the scope at the company in the URL settles that
     * without widening access, because the policy still asks for membership.
     * The hash is an address, not a credential.
     *
     * @param  string  $hash
     */
    private function reportedCompany($hash): Company
    {
        $company = Company::query()->where('unique_hash', $hash)->firstOrFail();

        BouncerFacade::scope()->to($company->id);

        $this->authorize('view report', $company);

        return $company;
    }

    /**
     * What every report prints around its figures: the company and its logo,
     * the window in the company's own date format, and the currency the
     * amounts are stated in.
     *
     * @return array<string, mixed>
     */
    private function pageChrome(Request $request, Company $company): array
    {
        $pattern = CompanySetting::getSetting('carbon_date_format', $company->id);
        $opened = Carbon::createFromFormat('Y-m-d', $request->from_date)->translatedFormat($pattern);
        $closed = Carbon::createFromFormat('Y-m-d', $request->to_date)->translatedFormat($pattern);
        $currencyId = CompanySetting::getSetting('currency', $company->id);
        $currency = Currency::findOrFail($currencyId);

        return [
            'company' => $company,
            'logo' => $company->logo_path,
            'from_date' => $opened,
            'to_date' => $closed,
            'currency' => $currency,
        ];
    }

    /**
     * Hand the rendered report over in whichever of the three shapes the query
     * string asks for.
     *
     * Reports have no template chooser, so an override is a file of the same
     * name dropped into storage/app/templates/pdf/reports/, which the resolver
     * prefers over the built-in one.
     *
     * The document is built before the preview branch is taken and not after:
     * a preview costs a full render it never uses, which is wasteful but is
     * also what the templates have always been exercised through.
     */
    private function emit(Request $request, string $design)
    {
        $design = PdfTemplateUtils::resolveView('reports', $design);

        $document = Pdf::loadView($design, [], PdfPageSetup::forReports());

        if ($request->exists('preview')) {
            return view($design);
        }

        return $request->exists('download') ? $document->download() : $document->stream();
    }
}
