<?php

namespace Modules\LrReceipts\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\LrReceipts\Application\TripStopPlanner;

class EligibleLrResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $routes = app(TripStopPlanner::class);

        return [
            'id' => $this->id,
            'number' => $this->invoice_number,
            'date' => $this->invoice_date,
            'customer_id' => $this->customer_id,
            'customer' => $this->customer?->name,
            'truck_no' => $this->tr_truck_no,
            'consignee' => $this->consigneeCustomer?->name,
            'from' => $routes->from($this->resource),
            'to' => $routes->to($this->resource),
            'packages' => $this->tr_no_of_articles,
            'actual_weight' => $this->tr_actual_weight,
            'charged_weight' => $this->tr_charged_weight,
            'weight' => $this->tr_charged_weight ?: $this->tr_actual_weight,
        ];
    }
}
