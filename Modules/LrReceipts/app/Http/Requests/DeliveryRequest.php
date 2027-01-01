<?php

namespace Modules\LrReceipts\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LrReceipts\Models\DeliveryEvent;

class DeliveryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'outcome' => ['required', Rule::in(DeliveryEvent::OUTCOMES)],
            'occurred_at' => ['required', 'date'],
            'receiver_name' => ['requiredIf:outcome,'.DeliveryEvent::DELIVERED, 'nullable', 'string', 'max:255'],
            'receiver_phone' => ['nullable', 'string', 'max:40'],
            'reason' => ['requiredUnless:outcome,'.DeliveryEvent::DELIVERED, 'nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'follow_up_assignee_id' => ['nullable', 'integer'],
            'follow_up_due_at' => ['nullable', 'date'],
            'lr_ids' => ['sometimes', 'array', 'min:1'],
            'lr_ids.*' => ['integer', 'distinct'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
