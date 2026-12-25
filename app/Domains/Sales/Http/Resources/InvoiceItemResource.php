<?php

namespace App\Domains\Sales\Http\Resources;

use App\Domains\Metadata\Http\Resources\CustomFieldValueResource;
use App\Domains\Sales\Contracts\TransportDocumentAccess;
use App\Domains\Taxation\Http\Resources\TaxResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of an invoice as the admin API publishes it.
 *
 * The line is a snapshot: the catalogue item it came from is only referenced by
 * id, every figure is stored on the row itself, and each amount is paired with
 * its `base_` twin (the same money converted at the document's exchange rate).
 * Line taxes and custom field values ride along whenever the row has any.
 */
class InvoiceItemResource extends JsonResource
{
    /**
     * @param  Request  $request
     */
    public function toArray($request): array
    {
        $item = $this->resource;

        $data = [
            'id' => $item->id,
            'name' => $item->name,
            'description' => $item->description,
            'discount_type' => $item->discount_type,
            'price' => $item->price,
            'quantity' => $item->quantity,
            'unit_name' => $item->unit_name,
            'discount' => $item->discount,
            'discount_val' => $item->discount_val,
            'tax' => $item->tax,
            'total' => $item->total,
            'invoice_id' => $item->invoice_id,
            'item_id' => $item->item_id,
            'company_id' => $item->company_id,
            'base_price' => $item->base_price,
            'exchange_rate' => $item->exchange_rate,
            'base_discount_val' => $item->base_discount_val,
            'base_tax' => $item->base_tax,
            'base_total' => $item->base_total,
            'recurring_invoice_id' => $item->recurring_invoice_id,
            // Hisabkitabb feature v1 changes — transport receipt line
            // fields; null on ordinary invoice lines.
            'tr_consignment_number' => $item->tr_consignment_number,
            'tr_consignment_date' => $item->tr_consignment_date,
            'tr_pkg_weight' => $item->tr_pkg_weight,
            'tr_pkg' => $item->tr_pkg,
            'tr_rate' => $item->tr_rate,
            'tr_lr_charge' => $item->tr_lr_charge,
            'tr_dd_charge' => $item->tr_dd_charge,
            'tr_other_charge' => $item->tr_other_charge,
            'tr_party_inv_no' => $item->tr_party_inv_no,
            'tr_from_name' => $item->tr_from_name,
            'tr_to_name' => $item->tr_to_name,
            'tr_truck_no' => $item->tr_truck_no,
            'taxes' => $this->when(
                $item->taxes()->exists(),
                fn () => TaxResource::collection($item->taxes)
            ),
            'fields' => $this->when(
                $item->fields()->exists(),
                fn () => CustomFieldValueResource::collection($item->fields)
            ),
        ];

        $invoice = $item->relationLoaded('invoice') ? $item->getRelation('invoice') : $item->invoice;
        $user = $request->user();
        if ($invoice === null || $user === null) {
            return $data;
        }

        $visibility = app(TransportDocumentAccess::class)->financialVisibility($user, $invoice);
        if ($visibility === null) {
            return $data;
        }

        $allowed = $invoice->type === $invoice::TYPE_LORRY_RECEIPT
            ? $visibility['costs']
            : $visibility['revenue'];
        if ($allowed) {
            return $data;
        }

        foreach ([
            'discount', 'discount_val', 'price', 'tax', 'total', 'base_price',
            'exchange_rate', 'base_discount_val', 'base_tax', 'base_total',
            'tr_rate', 'tr_lr_charge', 'tr_dd_charge', 'tr_other_charge', 'taxes',
        ] as $field) {
            unset($data[$field]);
        }

        return $data;
    }
}
