<?php

namespace App\Domains\Sales\Http\Resources\CustomerPortal;

use Illuminate\Http\Request;

/**
 * An LR receipt with its customer-facing transport route. The financial and
 * PDF fields come from the portal invoice resource; only the route fields
 * needed by the LR portal pages are added here.
 */
class LrReceiptResource extends InvoiceResource
{
    /**
     * @param  Request  $request
     */
    public function toArray($request): array
    {
        $receipt = $this->resource;
        $podFiles = $receipt->getMedia('proof_of_delivery');

        return array_merge(parent::toArray($request), [
            'tr_truck_no' => $receipt->tr_truck_no,
            'tr_from_name' => $receipt->tr_from_name,
            'tr_to_name' => $receipt->tr_to_name,
            'tr_consignor' => $this->uppercase($receipt->customer?->name ?: $receipt->tr_consignor),
            'tr_consignee' => $this->uppercase($receipt->consigneeCustomer?->name ?: $receipt->tr_consignee),
            'tr_eway_bill_no' => $receipt->tr_eway_bill_no,
            'tr_delivery_at' => $receipt->tr_delivery_at,
            'has_pod' => $podFiles->isNotEmpty(),
            'pod_files' => $podFiles->map(fn ($media): array => [
                'id' => $media->id,
                'name' => $media->file_name,
                'url' => "/api/v1/{$receipt->company->slug}/customer/lr-receipts/{$receipt->id}/pod/{$media->id}",
            ])->values(),
        ]);
    }

    private function uppercase(?string $value): ?string
    {
        return $value === null ? null : mb_strtoupper($value, 'UTF-8');
    }
}
