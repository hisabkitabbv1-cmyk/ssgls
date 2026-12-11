<?php

namespace App\Domains\Reporting\Http\Controllers\Company;

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Purchases\Models\Bill;
use App\Domains\Reporting\Http\Requests\DashboardRequest;
use App\Domains\Reporting\Queries\CashflowQuery;
use App\Domains\Reporting\Queries\PurchasesQuery;
use App\Domains\Reporting\Queries\ReceivablesAgingQuery;
use App\Domains\Sales\Models\Estimate;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Http\Controller;
use App\Support\Modules\ModuleSwitch;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Silber\Bouncer\BouncerFacade;

/**
 * The company overview: the money series over a period, the headline counters
 * and the two "latest activity" lists.
 *
 * The period is the company's fiscal year (see ReportingPeriod::fiscalYear),
 * the one before it with `previous_year`, or the `from_date`/`to_date` range
 * the request names.
 */
class DashboardController extends Controller
{
    /**
     * @return JsonResponse
     */
    public function __invoke(DashboardRequest $request, ReceivablesAgingQuery $receivables, CashflowQuery $cashflowQuery)
    {
        $companyId = $request->header('company');
        $company = $companyId ? Company::find($companyId) : null;

        if ($company === null && $request->user()?->isSuperAdmin()) {
            $company = $request->user()->companies()->first();

            if ($company !== null) {
                $companyId = (string) $company->id;
                $request->headers->set('company', $companyId);
                request()->headers->set('company', $companyId);
            }
        }

        $this->authorize('view dashboard', $company);

        // The money chart: the fiscal year by default, or the range asked for
        $period = $request->reportingPeriod(CompanySetting::getSetting('fiscal_year', $companyId));
        $cashflow = $cashflowQuery->series($period);

        $chartData = [
            'months' => $cashflow['labels'],
            'invoice_totals' => $cashflow['invoices'],
            'expense_totals' => $cashflow['expenses'],
            'receipt_totals' => $cashflow['receipts'],
            'net_income_totals' => $cashflow['net'],
        ];

        $customerCount = Customer::query()->whereCompany()->count();

        // "How many invoices did we issue" counts issued documents, so the
        // reversals are left out. The money figures above deliberately keep
        // them: a credit note's negated total is exactly what nets a sale back
        // out. The outstanding sum below keeps them too, which is a quirk
        // rather than a decision — a credit note's due amount is always zero,
        // so it adds nothing, and the sum has always been taken over the lot.
        // HisabKitab feature — one count per document kind, so the dashboard
        // can show each of them separately: invoices, the two customer receipt
        // kinds and the challans. A challan counts here as a document of the
        // company; the money it owes sits on the purchases side.
        $documentTypeCounts = Invoice::query()
            ->whereCompany()
            ->whereIn('type', ModuleSwitch::lrReceipts()
                ? [
                    Invoice::TYPE_INVOICE,
                    Invoice::TYPE_INVOICE_RECEIPT,
                    Invoice::TYPE_LR_RECEIPT,
                    Invoice::TYPE_LORRY_RECEIPT,
                ]
                : [Invoice::TYPE_INVOICE])
            ->selectRaw('type, count(*) as aggregate')
            ->groupBy('type')
            ->pluck('aggregate', 'type');

        $estimateCount = Estimate::query()
            ->whereCompany()
            ->where(fn ($query) => $query->whereNull('template_name')->orWhere('template_name', '!=', 'quotation'))
            ->count();

        $quotationCount = Estimate::query()
            ->whereCompany()
            ->where('template_name', 'quotation')
            ->count();

        // HisabKitab feature — LR receipts and lorry receipts (challans) are
        // not receivables: whatever a stale record may say, the hire money
        // sits on the purchases side, so the amount due counts sales
        // documents only. With the module off, upstream's plain sum runs.
        $amountDue = ModuleSwitch::lrReceipts()
            ? Invoice::query()
                ->whereCompany()
                ->whereSalesDocument()
                ->whereNotIn('type', [Invoice::TYPE_LR_RECEIPT, Invoice::TYPE_LORRY_RECEIPT])
                ->sum('base_due_amount')
            : Invoice::query()
                ->whereCompany()
                ->sum('base_due_amount');

        // Raw models rather than InvoiceResource: each loaded relation is
        // serialized with the full $appends set, so a column-limited
        // creditNotes load blew up inside the date accessors (the children
        // arrive without company_id) and loading them whole would run those
        // appends per credit note for nothing. Neither list needs the relation
        // anyway — credited_status is a resource-level field, and a fully
        // credited invoice has no due amount left, so it never reaches here.
        // HisabKitab feature — the card at the bottom shows the documents that
        // still have money coming. While the module is on, LR receipts and
        // lorry receipts never appear here: they are not receivables (the
        // hire money sits on the purchases side), so a stale due amount on one
        // must not surface as a sales receivable. Module off → upstream list.
        $recentDueInvoices = Invoice::with('customer')
            ->whereCompany()->where('base_due_amount', '>', 0)
            ->when(ModuleSwitch::lrReceipts(), function ($query) {
                $query->whereNotIn('type', [Invoice::TYPE_LR_RECEIPT, Invoice::TYPE_LORRY_RECEIPT]);
            })
            ->take(5)
            ->latest()
            ->get();

        $recentInvoiceReceipts = Invoice::with('customer')
            ->whereCompany()
            ->where('type', Invoice::TYPE_INVOICE_RECEIPT)
            ->take(5)
            ->latest()
            ->get();

        $recentEstimates = Estimate::with('customer')
            ->whereCompany()
            ->take(5)
            ->latest()
            ->get();

        // Both lists are gated on the viewer's own document rights and come
        // back empty — never absent — when those are missing. The counters and
        // the money figures are not gated at all: holding the dashboard
        // ability is enough to see company revenue.
        return response()->json([
            'total_amount_due' => $amountDue,
            'receivables' => $receivables->summary($companyId, Carbon::now()),
            'total_customer_count' => $customerCount,
            // [Hisabkitabb feature v1] one count per document kind.
            'total_invoice_count' => (int) ($documentTypeCounts[Invoice::TYPE_INVOICE] ?? 0),
            'total_invoice_receipt_count' => (int) ($documentTypeCounts[Invoice::TYPE_INVOICE_RECEIPT] ?? 0),
            'total_lr_receipt_count' => (int) ($documentTypeCounts[Invoice::TYPE_LR_RECEIPT] ?? 0),
            'total_lorry_receipt_count' => (int) ($documentTypeCounts[Invoice::TYPE_LORRY_RECEIPT] ?? 0),
            'total_estimate_count' => $estimateCount,
            'total_quotation_count' => $quotationCount,

            'recent_due_invoices' => BouncerFacade::can('view-invoice', Invoice::class) ? $recentDueInvoices : [],
            'recent_invoice_receipts' => BouncerFacade::can('view-invoice', Invoice::class) ? $recentInvoiceReceipts : [],
            'recent_estimates' => BouncerFacade::can('view-estimate', Estimate::class) ? $recentEstimates : [],

            'chart_data' => $chartData,

            'total_sales' => $cashflow['total_sales'],
            'total_receipts' => $cashflow['total_receipts'],
            'total_expenses' => $cashflow['total_expenses'],
            'payables' => BouncerFacade::can('view-bill', Bill::class)
                ? app(PurchasesQuery::class)->payables((int) $companyId)
                : null,
            'total_net_income' => $cashflow['total_net_income'],
            'period' => $cashflow['period'],
        ]);
    }
}
