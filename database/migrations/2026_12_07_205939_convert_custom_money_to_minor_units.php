<?php

// HisabKitab feature

use App\Domains\Sales\Models\EstimateItem;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const LR_MONEY_FIELDS = [
        'tr_goods_value',
        'tr_basic_freight',
        'tr_hamali',
        'tr_fov',
        'tr_local_collection',
        'tr_door_delivery',
        'tr_docket_charge',
        'tr_other_charge',
        'tr_net_amount',
    ];

    private const INVOICE_RECEIPT_MONEY_FIELDS = [
        'tr_rate',
        'tr_lr_charge',
        'tr_dd_charge',
        'tr_other_charge',
    ];

    private const QUOTATION_RATE_FIELDS = [
        'tr_rate_9mt',
        'tr_rate_10mt',
        'tr_rate_12mt',
        'tr_rate_15mt',
        'tr_rate_18mt',
        'tr_rate_24mt',
        'tr_rate_30mt',
    ];

    /**
     * Convert legacy major-unit transport and quotation fields to the integer
     * minor units used elsewhere. Core totals and lorry fields already use
     * minor units and are deliberately excluded.
     */
    public function up(): void
    {
        Invoice::query()
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->select(array_merge(['id'], self::LR_MONEY_FIELDS))
            ->chunkById(100, function ($receipts): void {
                foreach ($receipts as $receipt) {
                    $updates = $this->convertedAttributes($receipt, self::LR_MONEY_FIELDS);

                    if ($updates !== []) {
                        Invoice::query()->whereKey($receipt->id)->toBase()->update($updates);
                    }
                }
            });

        InvoiceItem::query()
            ->whereHas('invoice', fn ($query) => $query->where('type', Invoice::TYPE_INVOICE_RECEIPT))
            ->select(array_merge(['id'], self::INVOICE_RECEIPT_MONEY_FIELDS))
            ->chunkById(100, function ($items): void {
                foreach ($items as $item) {
                    $updates = $this->convertedAttributes($item, self::INVOICE_RECEIPT_MONEY_FIELDS);

                    if ($updates !== []) {
                        InvoiceItem::query()->whereKey($item->id)->toBase()->update($updates);
                    }
                }
            });

        EstimateItem::query()
            ->where(function ($query): void {
                foreach (self::QUOTATION_RATE_FIELDS as $field) {
                    $query->orWhereNotNull($field);
                }
            })
            ->select(array_merge(['id'], self::QUOTATION_RATE_FIELDS))
            ->chunkById(100, function ($items): void {
                foreach ($items as $item) {
                    $updates = $this->convertedAttributes($item, self::QUOTATION_RATE_FIELDS);

                    if ($updates !== []) {
                        EstimateItem::query()->whereKey($item->id)->toBase()->update($updates);
                    }
                }
            });
    }

    /**
     * Dividing on rollback would corrupt rows created after this migration.
     */
    public function down(): void
    {
        // Intentionally irreversible.
    }

    private function convertedAttributes(object $row, array $fields): array
    {
        $updates = [];

        foreach ($fields as $field) {
            if ($row->{$field} === null || $row->{$field} === '') {
                continue;
            }

            $updates[$field] = $this->majorToMinor($row->{$field});
        }

        return $updates;
    }

    private function majorToMinor(mixed $value): mixed
    {
        $normalized = str_replace(',', '', trim((string) $value));

        if (! is_numeric($normalized)) {
            // Legacy goods values sometimes end in "/-". Preserve genuinely
            // descriptive text such as "Copper wire" or "Rs. 12/kg" unchanged.
            if (! preg_match('/^([+-]?\d+(?:\.\d+)?)\s*\/-$/', $normalized, $matches)) {
                return $value;
            }

            $normalized = $matches[1];
        }

        return (int) round(((float) $normalized) * 100);
    }
};
