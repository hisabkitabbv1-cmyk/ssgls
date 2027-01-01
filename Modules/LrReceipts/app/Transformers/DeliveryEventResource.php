<?php

namespace Modules\LrReceipts\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'outcome' => $this->outcome,
            'receiver_name' => $this->receiver_name,
            'receiver_phone' => $this->receiver_phone,
            'occurred_at' => $this->occurred_at,
            'reason' => $this->reason,
            'notes' => $this->notes,
            'actor_id' => $this->actor_id,
            'follow_up_assignee_id' => $this->follow_up_assignee_id,
            'follow_up_due_at' => $this->follow_up_due_at,
        ];
    }
}
