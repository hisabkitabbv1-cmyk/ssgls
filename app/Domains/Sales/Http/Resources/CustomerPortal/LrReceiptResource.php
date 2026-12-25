<?php

namespace App\Domains\Sales\Http\Resources\CustomerPortal;

use Illuminate\Http\Request;
use Modules\LrReceipts\Application\LrPodService;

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
        $podFiles = collect(app(LrPodService::class)->files($receipt));

        return array_merge(parent::toArray($request), [
            'tr_truck_no' => $receipt->tr_truck_no,
            'tr_from_name' => $receipt->tr_from_name,
            'tr_to_name' => $receipt->tr_to_name,
            'tr_consignor' => $this->uppercase($receipt->customer?->name ?: $receipt->tr_consignor),
            'tr_consignee' => $this->uppercase($receipt->consigneeCustomer?->name ?: $receipt->tr_consignee),
            'tr_eway_bill_no' => $receipt->tr_eway_bill_no,
            'tr_delivery_at' => $receipt->tr_delivery_at,
            'has_pod' => $podFiles->contains(fn (array $file): bool => $file['status'] === 'APPROVED'),
            'has_pending_pod' => $podFiles->contains(fn (array $file): bool => $file['status'] === 'PENDING'),
            'pod_files' => $podFiles->map(fn (array $file): array => [
                ...$file,
                'url' => "/api/v1/{$receipt->company->slug}/customer/lr-receipts/{$receipt->id}/pod/{$file['id']}",
            ])->values(),
        ]);
    }

    private function uppercase(?string $value): ?string
    {
        return $value === null ? null : mb_strtoupper($value, 'UTF-8');
    }
}
