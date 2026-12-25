<?php

declare(strict_types=1);

namespace Modules\LrReceipts\Application;

use App\Domains\Accounts\Models\Company;
use App\Domains\Metadata\Models\CustomFieldValue;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Presentation data for the Transport Invoice Receipt.
 *
 * Transport line amounts deliberately remain Rate + Other + LR + DD. The
 * stored invoice total remains authoritative for the document and its words.
 */
class InvoiceReceiptPdfPresenter
{
    /** @var array<int, Collection<int, CustomFieldValue>> */
    private array $companyFields = [];

    /**
     * @return array{
     *     lines: list<array<string, mixed>>,
     *     calculated_total: int,
     *     grand_total: int,
     *     amount_in_words: string,
     *     credited_total: int,
     *     settled_total: int,
     *     bank_received: int,
     *     tds_amount: int,
     *     other_deduction_amount: int
     * }
     */
    public function present(Invoice $invoice): array
    {
        $invoice->load(['items.fields.customField']);
        $invoice->loadMissing(['creditNotes']);

        $lines = $invoice->items
            ->map(fn (InvoiceItem $item): array => $this->line($item))
            ->values()
            ->all();

        $calculatedTotal = array_sum(array_column($lines, 'total'));
        $grandTotal = (int) $invoice->total;

        if ($lines !== [] && $calculatedTotal !== $grandTotal) {
            Log::warning('Transport Invoice Receipt line total does not reconcile with the stored invoice total.', [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'calculated_total' => $calculatedTotal,
                'invoice_total' => $grandTotal,
            ]);
        }

        $creditedTotal = -(int) $invoice->creditNotes->sum('total');
        $settledTotal = max(0, $grandTotal - (int) $invoice->due_amount - $creditedTotal);
        $bankReceived = 0;
        $tdsAmount = 0;
        $otherDeductionAmount = 0;

        if ($settledTotal > 0) {
            $allocations = $invoice->allocations()->get(['amount', 'tds_amount', 'other_deduction_amount']);
            $bankReceived = (int) $allocations->sum('amount');
            $tdsAmount = (int) $allocations->sum('tds_amount');
            $otherDeductionAmount = (int) $allocations->sum('other_deduction_amount');
        }

        return [
            'lines' => $lines,
            'calculated_total' => $calculatedTotal,
            'grand_total' => $grandTotal,
            'amount_in_words' => $this->upper($this->numberToWords((int) floor($grandTotal / 100)).' Rupees Only'),
            'credited_total' => $creditedTotal,
            'settled_total' => $settledTotal,
            'bank_received' => $bankReceived,
            'tds_amount' => $tdsAmount,
            'other_deduction_amount' => $otherDeductionAmount,
        ];
    }

    /**
     * Company answers are loaded once per render rather than once per alias.
     */
    public function companyField(Invoice $invoice, array|string $keys): string
    {
        if (! $invoice->company_id) {
            return '';
        }

        $fields = $this->companyFields[$invoice->company_id] ??= CustomFieldValue::with('customField')
            ->where(function ($query) use ($invoice): void {
                $query->where(function ($companyQuery) use ($invoice): void {
                    $companyQuery->whereIn('custom_field_valuable_type', ['company', 'Company', Company::class])
                        ->where('custom_field_valuable_id', $invoice->company_id);
                })->orWhere(function ($companyQuery) use ($invoice): void {
                    $companyQuery->where('company_id', $invoice->company_id)
                        ->whereHas('customField', fn ($fieldQuery) => $fieldQuery->where('model_type', 'Company'));
                });
            })
            ->get();

        return $this->fieldValue($fields, $keys);
    }

    /**
     * Transport charge fields are stored in paise; only display divides them.
     */
    public function minorToMajor(mixed $value): mixed
    {
        if ($value === null || trim((string) $value) === '') {
            return '';
        }

        $normalized = str_replace(',', '', trim((string) $value));

        if (! is_numeric($normalized)) {
            return $value;
        }

        $major = $this->numericField($value) / 100;

        return (string) ((float) (int) $major === $major ? (int) $major : round($major, 2));
    }

    /**
     * @return array<string, mixed>
     */
    private function line(InvoiceItem $item): array
    {
        $rate = $this->itemField($item, ['rate']);
        $otherCharge = $this->itemField($item, ['other_charge']);
        $lrCharge = $this->itemField($item, ['lr_charge']);
        $ddCharge = $this->itemField($item, ['dd_charge']);
        $amount = $this->itemField($item, ['amount']);
        $calculatedAmount = null;

        if ($rate !== '' || $otherCharge !== '' || $lrCharge !== '' || $ddCharge !== '') {
            $calculatedAmount = (int) round(
                $this->numericField($rate)
                + $this->numericField($otherCharge)
                + $this->numericField($lrCharge)
                + $this->numericField($ddCharge)
            );
        }

        return [
            'rate' => $rate,
            'other_charge' => $otherCharge,
            'lr_charge' => $lrCharge,
            'dd_charge' => $ddCharge,
            'total' => $calculatedAmount ?? ($amount !== '' ? (int) round($this->numericField($amount)) : (int) $item->total),
            'consignment_no' => $this->upper($this->itemField($item, ['consignment_no', 'consignment_number', 'old_bill_number'])),
            'consignment_date' => $this->upper($this->itemField($item, ['consignment_date', 'old_bill_date', 'date'])),
            'party_inv_no' => $this->upper($this->itemField($item, ['party_inv_no', 'invoice_no', 'invoice_number'])),
            'from' => $this->upper($this->itemField($item, ['from'])),
            'to' => $this->upper($this->itemField($item, ['destination', 'to'])),
            'vehicle_no' => $this->upper($this->itemField($item, ['vehicle_no', 'vehicle_number'])),
            'pkg' => $this->upper($this->itemField($item, ['pkg', 'package', 'packages'])),
            'weight' => $this->upper($this->itemField($item, ['weight', 'charged_weight_kgs', 'charged_weight'])),
        ];
    }

    private function itemField(InvoiceItem $item, array $keys): mixed
    {
        $aliases = [
            'from' => ['tr_from_name', 'tr_from_code', 'from_name', 'from_code'],
            'to' => ['tr_to_name', 'tr_to_code', 'to_name', 'to_code'],
            'destination' => ['tr_to_name', 'tr_to_code', 'to_name', 'to_code'],
            'vehicle_no' => ['tr_truck_no', 'tr_lorry_no', 'truck_no', 'lorry_no', 'vehicle_no'],
            'vehicle_number' => ['tr_truck_no', 'tr_lorry_no', 'truck_no', 'lorry_no', 'vehicle_number'],
            'truck_no' => ['tr_truck_no', 'tr_lorry_no', 'truck_no', 'lorry_no'],
            'consignment_no' => ['tr_consignment_number', 'consignment_number', 'consignment_no'],
            'consignment_number' => ['tr_consignment_number', 'consignment_number'],
            'old_bill_number' => ['tr_consignment_number', 'consignment_number'],
            'consignment_date' => ['tr_consignment_date', 'consignment_date'],
            'old_bill_date' => ['tr_consignment_date', 'consignment_date'],
            'date' => ['tr_consignment_date', 'consignment_date'],
            'invoice_no' => ['tr_party_inv_no', 'party_inv_no', 'invoice_no'],
            'invoice_number' => ['tr_party_inv_no', 'party_inv_no', 'invoice_number'],
            'party_inv_no' => ['tr_party_inv_no', 'party_inv_no'],
            'pkg' => ['tr_pkg_weight', 'pkg', 'tr_packing', 'packing'],
            'package' => ['tr_pkg_weight', 'pkg', 'tr_packing', 'packing'],
            'packages' => ['tr_pkg_weight', 'pkg', 'tr_packing', 'packing'],
            'weight' => ['tr_charged_weight', 'charged_weight', 'weight'],
            'charged_weight' => ['tr_charged_weight', 'charged_weight', 'weight'],
            'charged_weight_kgs' => ['tr_charged_weight', 'charged_weight', 'weight'],
            'rate' => ['tr_rate', 'rate'],
            'other_charge' => ['tr_other_charge', 'other_charge'],
            'lr_charge' => ['tr_lr_charge', 'lr_charge'],
            'dd_charge' => ['tr_dd_charge', 'dd_charge'],
            'amount' => ['amount', 'total'],
        ];

        foreach ($keys as $rawKey) {
            $normalizedKey = strtolower(trim($rawKey));
            $candidates = $aliases[$normalizedKey] ?? [];
            array_unshift($candidates, $normalizedKey);

            if (! str_starts_with($normalizedKey, 'tr_')) {
                $candidates[] = 'tr_'.$normalizedKey;
            }

            foreach (array_unique($candidates) as $candidate) {
                if (isset($item->{$candidate}) && trim((string) $item->{$candidate}) !== '') {
                    return $item->{$candidate};
                }

                $camel = Str::camel($candidate);

                if (isset($item->{$camel}) && trim((string) $item->{$camel}) !== '') {
                    return $item->{$camel};
                }
            }
        }

        return $this->fieldValue($item->fields ?? [], $keys);
    }

    /**
     * @param  iterable<int, CustomFieldValue>  $fields
     */
    private function fieldValue(iterable $fields, array|string $keys): string
    {
        $keys = collect((array) $keys)->map(fn ($key): string => $this->normalize($key));

        foreach ($fields as $field) {
            if (! $field->customField) {
                continue;
            }

            $candidates = collect([
                $field->customField->slug,
                $field->customField->name,
                $field->customField->label,
            ])->filter()->map(fn ($candidate): string => $this->normalize($candidate));

            foreach ($keys as $key) {
                if (
                    $candidates->contains($key)
                    || $candidates->contains('CUSTOM_INVOICE_'.$key)
                    || $candidates->contains('CUSTOM_ITEM_'.$key)
                    || $candidates->contains('CUSTOM_CUSTOMER_'.$key)
                    || $candidates->contains('CUSTOM_COMPANY_'.$key)
                ) {
                    $answer = $field->defaultAnswer ?: ($field->string_answer ?? '');

                    if ($answer !== null && $answer !== '') {
                        return (string) $answer;
                    }
                }
            }
        }

        return '';
    }

    private function normalize(mixed $value): string
    {
        return strtoupper(trim(preg_replace('/[^A-Z0-9]+/i', '_', (string) $value), '_'));
    }

    private function numericField(mixed $value): float
    {
        return (float) preg_replace('/[^0-9.\-]/', '', (string) $value);
    }

    private function upper(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return mb_strtoupper((string) $value, 'UTF-8');
    }

    private function numberToWords(int $number): string
    {
        if ($number < 0) {
            return trim('Minus '.$this->numberToWords(abs($number)));
        }

        if ($number === 0) {
            return 'Zero';
        }

        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        if ($number < 20) {
            return $ones[$number];
        }

        if ($number < 100) {
            return trim($tens[intdiv($number, 10)].' '.$ones[$number % 10]);
        }

        if ($number < 1000) {
            $remainder = $number % 100;

            return trim($ones[intdiv($number, 100)].' Hundred'.($remainder ? ' '.$this->numberToWords($remainder) : ''));
        }

        if ($number < 100000) {
            $remainder = $number % 1000;

            return trim($this->numberToWords(intdiv($number, 1000)).' Thousand'.($remainder ? ' '.$this->numberToWords($remainder) : ''));
        }

        if ($number < 10000000) {
            $remainder = $number % 100000;

            return trim($this->numberToWords(intdiv($number, 100000)).' Lakh'.($remainder ? ' '.$this->numberToWords($remainder) : ''));
        }

        $remainder = $number % 10000000;

        return trim($this->numberToWords(intdiv($number, 10000000)).' Crore'.($remainder ? ' '.$this->numberToWords($remainder) : ''));
    }
}
