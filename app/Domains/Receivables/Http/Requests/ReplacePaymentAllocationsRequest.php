<?php

// HisabKitab feature — this file carries HisabKitab changes.

namespace App\Domains\Receivables\Http\Requests;

use App\Support\Modules\ModuleSwitch;
use Illuminate\Foundation\Http\FormRequest;

class ReplacePaymentAllocationsRequest extends FormRequest
{
    /**
     * Access is settled by the controller, against the payment whose rows
     * are being re-cut; this class only shapes input.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The complete row set for one payment; an empty list clears it.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'allocations' => ['present', 'array'],
            'allocations.*.invoice_id' => ['required', 'integer', 'distinct'],
            // HisabKitab feature — on the vanilla (Invoice) side of the master
            // switch the rows validate exactly upstream's rules.
            'allocations.*.amount' => [
                'required',
                'integer',
                ModuleSwitch::lrReceipts() ? 'min:0' : 'min:1',
            ],
            ...(ModuleSwitch::lrReceipts() ? [
                'allocations.*.tds_amount' => ['sometimes', 'nullable', 'integer', 'min:0'],
                'allocations.*.other_deduction_amount' => ['sometimes', 'nullable', 'integer', 'min:0'],
            ] : []),
        ];
    }
}
