<?php

// HisabKitab feature — the LR sales report lives in the LrReceipts module.

namespace Modules\LrReceipts\Http\Controllers;

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Money\Models\Currency;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Platform\Http\Controller;
use App\Platform\Pdf\Facades\Pdf;
use App\Platform\Pdf\Rendering\PdfPageSetup;
use App\Platform\Pdf\Rendering\PdfTemplateUtils;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Silber\Bouncer\BouncerFacade;

/**
 * What was sold over a period, rolled up by consignment (LR) number.
 */
class LrSalesReportController extends Controller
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

        $opened = Carbon::createFromFormat('Y-m-d', $request->from_date)->format('Y-m-d');
        $closed = Carbon::createFromFormat('Y-m-d', $request->to_date)->format('Y-m-d');
        $salesTypes = [
            Invoice::TYPE_INVOICE,
            Invoice::TYPE_INVOICE_RECEIPT,
            Invoice::TYPE_CREDIT_NOTE,
        ];

        $items = InvoiceItem::query()
            ->whereCompany($company->id)
            ->with(['invoice' => fn ($query) => $query->with('customer:id,name')])
            ->whereHas('invoice', fn ($invoice) => $invoice
                ->whereBetween('invoice_date', [$opened, $closed])
                ->whereIn('type', $salesTypes),
            )
            ->get();

        $grouped = [];

        foreach ($items as $item) {
            $lrNumber = trim((string) ($item->tr_consignment_number ?: $item->name));
            if ($lrNumber === '') {
                $lrNumber = '-';
            }

            if (! isset($grouped[$lrNumber])) {
                $grouped[$lrNumber] = [
                    'lr_number' => $lrNumber,
                    'first_date' => (string) ($item->invoice?->invoice_date ?? ''),
                    'dates' => [],
                    'invoice_numbers' => [],
                    'customer_names' => [],
                    'total_amount' => 0,
                ];
            }

            $invoiceDate = (string) ($item->invoice?->invoice_date ?? '');
            if ($invoiceDate !== '' && ($grouped[$lrNumber]['first_date'] === '' || $invoiceDate < $grouped[$lrNumber]['first_date'])) {
                $grouped[$lrNumber]['first_date'] = $invoiceDate;
            }

            $formattedDate = (string) ($item->invoice?->formatted_invoice_date ?? '');
            if ($formattedDate !== '' && ! in_array($formattedDate, $grouped[$lrNumber]['dates'], true)) {
                $grouped[$lrNumber]['dates'][] = $formattedDate;
            }

            $invoiceNumber = (string) ($item->invoice?->invoice_number ?? '');
            if ($invoiceNumber !== '' && ! in_array($invoiceNumber, $grouped[$lrNumber]['invoice_numbers'], true)) {
                $grouped[$lrNumber]['invoice_numbers'][] = $invoiceNumber;
            }

            $customerName = (string) ($item->invoice?->customer?->name ?? '');
            if ($customerName !== '' && ! in_array($customerName, $grouped[$lrNumber]['customer_names'], true)) {
                $grouped[$lrNumber]['customer_names'][] = $customerName;
            }

            $grouped[$lrNumber]['total_amount'] += (int) $item->base_total;
        }

        $lrRows = collect($grouped)
            ->sort(function (array $a, array $b): int {
                $dateCmp = strcmp($a['first_date'], $b['first_date']);

                return $dateCmp !== 0 ? $dateCmp : strnatcasecmp($a['lr_number'], $b['lr_number']);
            })
            ->map(fn (array $row): object => (object) [
                'lr_number' => $row['lr_number'],
                'dates' => $row['dates'] !== [] ? implode(', ', $row['dates']) : '-',
                'invoice_numbers' => $row['invoice_numbers'] !== [] ? implode(', ', $row['invoice_numbers']) : '-',
                'customer_names' => $row['customer_names'] !== [] ? implode(', ', $row['customer_names']) : '-',
                'total_amount' => $row['total_amount'],
            ])
            ->values();

        view()->share([
            'lrRows' => $lrRows,
            'totalAmount' => $lrRows->sum('total_amount'),
        ] + $this->pageChrome($request, $company));

        return $this->emit($request, 'sales-lr');
    }

    private function reportedCompany(string $hash): Company
    {
        $company = Company::query()->where('unique_hash', $hash)->firstOrFail();

        BouncerFacade::scope()->to($company->id);

        $this->authorize('view report', $company);

        return $company;
    }

    /**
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
