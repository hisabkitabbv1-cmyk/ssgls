<?php

namespace App\Domains\Reporting\Queries;

use App\Domains\Accounts\Models\CompanySetting;
// HisabKitab feature — TDS withholding summary rides the tax-summary report.
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Taxation\Models\Tax;
use App\Domains\Taxation\Models\TaxType;
use App\Support\Modules\ModuleSwitch;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Tax on sales and on purchases over a period, by document date and whatever
 * has been paid: what the documents say, from their stored tax snapshots.
 *
 * Sales are every issued invoice and credit note (a credit note's tax is
 * negative), whether paid or not. Purchases are expenses and recorded bills
 * less supplier credits, as the purchases report counts them. Payments,
 * refunds and allocations never add GST of their own; customer-payment TDS
 * deductions are reported alongside as a separate withholding summary.
 */
class TaxSummaryQuery
{
    public function __construct(private readonly PurchasesQuery $purchases) {}

    /**
     * @return array{
     *     sales: Collection<int, Tax>,
     *     purchases: Collection<int, Tax>,
     *     tds_by_customer: Collection<int, object>,
     *     tds_payments: Collection<int, object>,
     * }
     */
    public function report(int $companyId, string $from, string $to): array
    {
        // HisabKitab feature — customer-payment TDS deductions, reported
        // alongside the GST summaries as a separate withholding block.
        $tdsPayments = $this->tdsPayments($companyId, $from, $to);

        return [
            'sales' => $this->templateRows($this->salesRows($companyId, $from, $to)),
            'purchases' => $this->templateRows($this->purchases->costs($companyId, $from, $to)['taxes']),
            'tds_by_customer' => $this->tdsByCustomer($tdsPayments),
            'tds_payments' => $tdsPayments,
        ];
    }

    /**
     * Customer payments with TDS deducted inside the selected period.
     *
     * @return Collection<int, object>
     */
    private function tdsPayments(int $companyId, string $from, string $to): Collection
    {
        $pattern = CompanySetting::getSetting('carbon_date_format', $companyId) ?: 'd M Y';

        return Payment::query()
            ->with(['customer:id,name'])
            ->where('company_id', $companyId)
            ->where('tds_amount', '>', 0)
            ->where('payment_date', '>=', $from)
            ->where('payment_date', '<', CarbonImmutable::parse($to)->addDay()->toDateString())
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get()
            ->map(function (Payment $payment) use ($pattern): object {
                $amount = (int) ($payment->base_tds_amount ?: $payment->tds_amount);

                return (object) [
                    'payment_id' => $payment->id,
                    'customer_id' => $payment->customer_id,
                    'customer_name' => $payment->customer?->name ?: '-',
                    'payment_number' => $payment->payment_number ?: '-',
                    'formatted_payment_date' => $payment->payment_date
                        ? CarbonImmutable::parse($payment->payment_date)->translatedFormat($pattern)
                        : '-',
                    'tds_amount' => $amount,
                ];
            });
    }

    /**
     * Aggregate TDS deductions by customer.
     *
     * @param  Collection<int, object>  $tdsPayments
     * @return Collection<int, object>
     */
    private function tdsByCustomer(Collection $tdsPayments): Collection
    {
        return $tdsPayments
            ->groupBy(fn (object $row): string => (string) ($row->customer_id ?? $row->customer_name))
            ->map(fn (Collection $rows): object => (object) [
                'customer_id' => $rows->first()->customer_id,
                'customer_name' => $rows->first()->customer_name,
                'payment_count' => $rows->count(),
                'total_tds_amount' => (int) $rows->sum('tds_amount'),
            ])
            ->sort(function (object $a, object $b): int {
                $amountCmp = $b->total_tds_amount <=> $a->total_tds_amount;

                return $amountCmp !== 0 ? $amountCmp : strnatcasecmp($a->customer_name, $b->customer_name);
            })
            ->values();
    }

    /**
     * Sales tax per tax type, name and rate, in the base currency. A tax row
     * may hang off the invoice or off one of its lines.
     *
     * @return list<array{tax_type_id: int|null, name: string, percent: mixed, amount: int}>
     */
    private function salesRows(int $companyId, string $from, string $to): array
    {
        $issued = fn (Builder $query) => $query
            ->where('company_id', $companyId)
            ->where('status', '!=', Invoice::STATUS_DRAFT)
            ->whereIn('type', ModuleSwitch::lrReceipts()
                ? [
                    Invoice::TYPE_INVOICE,
                    Invoice::TYPE_INVOICE_RECEIPT,
                    Invoice::TYPE_CREDIT_NOTE,
                ]
                : [Invoice::TYPE_INVOICE, Invoice::TYPE_CREDIT_NOTE])
            ->where('invoice_date', '>=', $from)
            ->where('invoice_date', '<', CarbonImmutable::parse($to)->addDay()->toDateString());

        $taxes = Tax::query()
            ->where('company_id', $companyId)
            ->where(fn (Builder $query) => $query
                ->whereHas('invoice', $issued)
                ->orWhereHas('invoiceItem.invoice', $issued))
            ->get();

        $rows = [];

        foreach ($taxes as $tax) {
            $key = $tax->tax_type_id.':'.$tax->name.':'.$tax->percent;
            $rows[$key] ??= [
                'tax_type_id' => $tax->tax_type_id,
                'name' => $tax->name,
                'percent' => $tax->percent,
                'amount' => 0,
            ];
            $rows[$key]['amount'] += (int) $tax->base_amount;
        }

        return array_values($rows);
    }

    /**
     * The rows as the Tax models installed report templates expect, with the
     * `total_tax_amount` and `taxType` relation they read.
     */
    private function templateRows(array $rows): Collection
    {
        return collect($rows)->map(function (array $row): Tax {
            $tax = (new Tax)->forceFill([
                'tax_type_id' => $row['tax_type_id'],
                'name' => $row['name'],
                'percent' => $row['percent'],
                'total_tax_amount' => $row['amount'],
            ]);
            $tax->setRelation('taxType', (new TaxType)->forceFill([
                'id' => $row['tax_type_id'],
                'name' => $row['name'],
            ]));

            return $tax;
        });
    }
}
