<?php

namespace Modules\LrReceipts\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DispatchCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $card = $this->resource;

        return [
            'id' => $card['id'],
            'number' => $card['number'],
            'pdf_url' => $card['pdf_url'],
            'date' => $card['date'],
            'from' => $card['from'],
            'to' => $card['to'],
            'customer_id' => $card['customer_id'],
            'consignor' => $card['consignor'],
            'consignee' => $card['consignee'],
            'packages' => $card['packages'],
            'status' => $card['status'],
            'board_status' => $card['board_status'],
            'stage_changed_at' => $card['stage_changed_at'],
            'current_trip' => $card['current_trip'],
            'associated_trip' => $card['associated_trip'],
            'current_leg_id' => $card['current_leg_id'],
            'vehicle' => $card['vehicle'],
            'driver' => $card['driver'],
            'next_stop' => $card['next_stop'],
            'pod_status' => $card['pod_status'],
            'pod_download_url' => $card['pod_download_url'],
            'billing_status' => $card['billing_status'],
            'billing_receipt_id' => $card['billing_receipt_id'],
            'billing_overdue' => $card['billing_overdue'],
            'lorry_receipt_status' => $card['lorry_receipt_status'],
            'tracking_status' => $card['tracking_status'],
            'follow_up' => $card['follow_up'],
        ];
    }
}
