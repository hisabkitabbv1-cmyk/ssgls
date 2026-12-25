<?php

namespace App\Platform\Audit\Application;

use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Models\Invoice;
use Illuminate\Database\Eloquent\Model;

class AuditSnapshot
{
    private const INTERNAL = [
        'id', 'company_id', 'creator_id', 'unique_hash',
        'created_at', 'updated_at', 'deleted_at', 'sequence_number', 'customer_sequence_number',
    ];

    /** @return array{attributes: array<string, mixed>} */
    public function state(Model $record): array
    {
        return ['attributes' => $this->attributes($record->getAttributes())];
    }

    /** @return array<string, mixed> */
    public function invoice(Invoice $invoice): array
    {
        $invoice->loadMissing(['items.taxes', 'taxes', 'fields.customField']);

        return [
            'attributes' => $this->attributes($invoice->getAttributes()),
            'items' => $invoice->items->map(fn ($item): array => [
                ...$this->attributes($item->getAttributes(), ['invoice_id']),
                'taxes' => $item->taxes->map(fn ($tax): array => $this->attributes($tax->getAttributes(), ['invoice_id', 'item_id']))->values()->all(),
            ])->values()->all(),
            'taxes' => $invoice->taxes->map(fn ($tax): array => $this->attributes($tax->getAttributes(), ['invoice_id', 'item_id']))->values()->all(),
            'custom_fields' => $this->customFields($invoice),
        ];
    }

    /** @return array<string, mixed> */
    public function payment(Payment $payment): array
    {
        $payment->loadMissing(['allocations', 'fields.customField']);

        return [
            'attributes' => $this->attributes($payment->getAttributes()),
            'allocations' => $payment->allocations
                ->map(fn ($allocation): array => $this->attributes($allocation->getAttributes(), ['payment_id']))
                ->sortBy('invoice_id')->values()->all(),
            'custom_fields' => $this->customFields($payment),
        ];
    }

    /** @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function attributes(array $attributes, array $internal = []): array
    {
        foreach ($attributes as $key => $value) {
            if (in_array($key, [...self::INTERNAL, ...$internal], true)
                || str_starts_with($key, 'base_')
                || preg_match('/password|secret|access_token|refresh_token/i', $key)) {
                unset($attributes[$key]);
            }
        }

        ksort($attributes);

        return $attributes;
    }

    /** @return array<string, array{name: string, value: mixed}> */
    private function customFields(Invoice|Payment $record): array
    {
        return $record->fields->sortBy('custom_field_id')->mapWithKeys(
            fn ($answer): array => [(string) $answer->custom_field_id => [
                'name' => (string) ($answer->customField?->name ?? "Field {$answer->custom_field_id}"),
                'value' => $answer->defaultAnswer,
            ]],
        )->all();
    }
}
