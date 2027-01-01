<?php

namespace Modules\LrReceipts\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\LrReceipts\Models\LorryPartyProfile;

class TripLorryDetailsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $trip = $this->resource;
        $receipt = $trip->lorryReceipt;
        $ids = collect([
            $receipt?->tr_owner_profile_id,
            $trip->driver_profile_id ?: $receipt?->tr_driver_profile_id,
            $receipt?->tr_broker_profile_id,
        ])->filter();
        $paidTo = $receipt
            ? LorryPartyProfile::query()->forCompany((int) $trip->company_id)->whereIn('id', $ids)
                ->where('customer_id', $receipt->customer_id)->value('id')
            : null;

        return [
            'owner_profile_id' => $receipt?->tr_owner_profile_id,
            'driver_profile_id' => $trip->driver_profile_id ?: $receipt?->tr_driver_profile_id,
            'broker_profile_id' => $receipt?->tr_broker_profile_id,
            'paid_to_profile_id' => $paidTo,
            'lorry_hire_amount' => (int) ($receipt?->tr_lorry_hire_amount ?? 0),
            'advance_amount' => (int) ($receipt?->tr_advance_amount ?? 0),
            'final_amount_paid' => (int) ($receipt?->tr_final_amount_paid ?? 0),
        ];
    }
}
