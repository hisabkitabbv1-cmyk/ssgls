<?php

namespace App\Domains\Sales\Http\Requests;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Metadata\Http\Requests\Concerns\ValidatesCustomFields;
use App\Domains\Sales\Application\Composition\InvoiceAttributes;
use App\Domains\Sales\Application\InvoicePaymentLinks;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Pdf\Rules\PdfTemplateExists;
use App\Rules\BelongsToCompany;
use App\Rules\PaymentLink;
use App\Support\Http\ChecksForUpdate;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;

/**
 * Validates the invoice write surface and assembles the attributes the service
 * layer persists. Money arrives as integer minor units.
 */
class InvoicesRequest extends FormRequest
{
    use ChecksForUpdate;
    use Concerns\ValidatesDocumentTaxPlaceholders;
    use ValidatesCustomFields;

    /**
     * Gatekeeping happens in the controller, against the invoice itself.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'invoice_date' => 'required',
            'due_date' => 'nullable',
            'customer_id' => ['required', new BelongsToCompany('customers', $this->header('company'))],
            'invoice_number' => ['required', $this->uniqueNumber()],
            // Hisabkitabb feature v1 changes — the document kind this
            // write creates; credit notes stay acceptable here because the
            // service overrides the kind (CreditNoteService mints them), and
            // receipts are the only other kinds allowed.
            ...(ModuleSwitch::lrReceipts()
                ? ['type' => ['nullable', Rule::in(array_merge(Invoice::RECEIPT_TYPES, [Invoice::TYPE_CREDIT_NOTE]))]]
                : []),
            'lr_trip_id' => 'nullable|integer',
            'exchange_rate' => $this->foreignCurrency() ? 'required' : 'nullable',
            'discount' => 'numeric|required',
            'discount_val' => 'integer|required',
            'sub_total' => 'numeric|required',
            'total' => 'numeric|max:999999999999|required',
            'tax' => 'required',
            'template_name' => ['required', new PdfTemplateExists('invoice')],
            'payment_link' => ['nullable', 'string', 'max:'.InvoicePaymentLinks::MAX_LENGTH, new PaymentLink],
            // Hisabkitabb feature v1 changes — a lorry receipt (challan)
            // carries no line items; every other document kind does.
            'items' => ModuleSwitch::lrReceipts() && $this->isLorryReceipt() ? 'nullable|array' : 'required|array',
            'items.*' => 'required|max:255',
            'items.*.description' => 'nullable',
            'items.*.name' => 'required',
            'items.*.quantity' => 'numeric|required',
            'items.*.price' => 'numeric|required',
            'items.*.item_id' => ['nullable', new BelongsToCompany('items', $this->header('company'))],
            'items.*.taxes' => ['sometimes', 'array'],
            'items.*.taxes.*.tax_type_id' => ['nullable', new BelongsToCompany('tax_types', $this->header('company'))],
            'taxes' => ['sometimes', 'array'],
            'taxes.*.tax_type_id' => ['nullable', new BelongsToCompany('tax_types', $this->header('company'))],
            ...(ModuleSwitch::lrReceipts() ? $this->receiptFieldRules() : []),

            ...$this->customFieldRules(),
            ...$this->customFieldRules('items.*.custom_fields'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->validateDocumentTaxPlaceholders($validator);
        $this->validateCustomFieldAnswers($validator);
        $this->validateCustomFieldAnswers($validator, 'items.*.custom_fields');
    }

    /**
     * The stored attributes for a create or an update.
     *
     * @return array<string, mixed>
     */
    public function getInvoicePayload(): array
    {
        return InvoiceAttributes::fromInput($this->all(), $this->header('company'), $this->user()?->id);
    }

    /**
     * Numbers are unique inside a company; on a replace the invoice being
     * written is exempt from its own number.
     */
    private function uniqueNumber(): Unique
    {
        $rule = Rule::unique('invoices')->where('company_id', $this->header('company'));

        // Hisabkitabb feature v1 changes — each document kind keeps its own
        // number series, so uniqueness is scoped to the kind being written:
        // an LR Receipt "123" never collides with an Invoice "123".
        $type = $this->input('type');

        if (ModuleSwitch::lrReceipts() && in_array($type, Invoice::RECEIPT_TYPES, true)) {
            $rule->where('type', $type);
        } else {
            $rule->where('type', Invoice::TYPE_INVOICE);
        }

        return $this->isUpdate()
            ? $rule->ignore($this->route('invoice')->id)
            : $rule;
    }

    /**
     * Hisabkitabb feature v1 changes — true when this write is a lorry
     * receipt (challan), the one document kind without line items.
     */
    private function isLorryReceipt(): bool
    {
        return ModuleSwitch::lrReceipts() && $this->input('type') === Invoice::TYPE_LORRY_RECEIPT;
    }

    /**
     * HisabKitab feature — the transport receipt fields, present only on
     * the receipt kinds; valid only while the module is on.
     *
     * @return array<string, mixed>
     */
    private function receiptFieldRules(): array
    {
        return [

            // Hisabkitabb feature v1 changes — transport receipt fields,
            // present only on the receipt kinds; money as integer minor
            // units like every other amount here.
            'consignee_customer_id' => 'nullable|integer',
            'tr_from_name' => 'nullable|string|max:255',
            'tr_to_name' => 'nullable|string|max:255',
            'tr_truck_no' => 'nullable|string|max:255',
            'tr_mode_of_payment' => 'nullable|string|max:255',
            'tr_gst_payable_by' => ['nullable', Rule::in(['CONSIGNOR', 'CONSIGNEE'])],
            'tr_description_goods' => 'nullable|string|max:255',
            'tr_hsn_code' => 'nullable|string|max:255',
            'tr_eway_bill_no' => 'nullable|string|max:255',
            'tr_party_invoice_no' => 'nullable|string|max:255',
            'tr_no_of_articles' => 'nullable|string|max:255',
            'tr_packing' => 'nullable|string|max:255',
            'tr_delivery_at' => 'nullable|string|max:255',
            'tr_actual_weight' => 'nullable|string|max:255',
            'tr_charged_weight' => 'nullable|string|max:255',
            'tr_goods_value' => [
                'nullable',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_int($value)) {
                        if ($value < 0) {
                            $fail('The :attribute field must be at least 0.');
                        }

                        return;
                    }

                    if (is_string($value)) {
                        if (mb_strlen($value) > 255) {
                            $fail('The :attribute field must not be greater than 255 characters.');
                        }

                        return;
                    }

                    $fail('The :attribute field must be an integer or a string.');
                },
            ],
            'tr_pod_required' => 'nullable|boolean',
            'tr_basic_freight' => 'nullable|integer|min:0',
            'tr_hamali' => 'nullable|integer|min:0',
            'tr_fov' => 'nullable|integer|min:0',
            'tr_time' => 'nullable|string|max:255',
            'tr_local_collection' => 'nullable|integer|min:0',
            'tr_door_delivery' => 'nullable|integer|min:0',
            'tr_docket_charge' => 'nullable|integer|min:0',
            'tr_other_charge' => 'nullable|integer|min:0',
            'tr_net_amount' => 'nullable|integer|min:0',
            'tr_bill_id' => 'nullable|integer',
            'tr_lorry_no' => 'nullable|string|max:255',
            'tr_no_of_pages' => 'nullable|string|max:255',
            'tr_no_of_packages' => 'nullable|string|max:255',
            'tr_regd_at' => 'nullable|string|max:255',
            'tr_received_no_bilties' => 'nullable|string|max:255',
            'tr_lorry_hire_amount' => 'nullable|integer|min:0',
            'tr_other_charges_amount' => 'nullable|integer|min:0',
            'tr_detention_amount' => 'nullable|integer|min:0',
            'tr_extra_hire_amount' => 'nullable|integer|min:0',
            'tr_final_other_amount' => 'nullable|integer|min:0',
            'tr_net_amount_payable' => 'nullable|integer|min:0',
            // Hisabkitab feature
            'tr_less_advance_other_branch_amount' => 'nullable|integer|min:0',
            'tr_less_deduction_claims_amount' => 'nullable|integer|min:0',
            'tr_final_amount_paid' => 'nullable|integer|min:0',
            'tr_advance_amount' => 'nullable|integer|min:0',
            'tr_advance_on' => 'nullable|date',
            'tr_advance_cash_cheque_no' => 'nullable|string|max:255',
            'tr_advance_bank' => 'nullable|string|max:255',
            'tr_advance_payment_method_id' => 'nullable|integer',
            // HisabKitab feature
            'tr_final_payment_method_id' => 'nullable|integer',
            'tr_final_cash_cheque_no' => 'nullable|string|max:255',
            'tr_final_bank' => 'nullable|string|max:255',
            'tr_final_balance_on' => 'nullable|date',
            'tr_balance_payable_at' => 'nullable|string|max:255',

            // HisabKitab feature — the challan's trip and vehicle details, the
            // party auto-fill targets, and the hire settlement figures.
            'tr_paid_to' => 'nullable|string|max:255',
            'tr_final_paid_to' => 'nullable|string|max:255',
            'tr_body_type' => 'nullable|string|max:255',
            'tr_make' => 'nullable|string|max:255',
            'tr_vehicle_model' => 'nullable|string|max:255',
            'tr_colour' => 'nullable|string|max:255',
            'tr_chasis_no' => 'nullable|string|max:255',
            'tr_engine_no' => 'nullable|string|max:255',
            'tr_loaded_by' => 'nullable|string|max:255',
            'tr_balance_amount' => 'nullable|integer|min:0',
            'tr_final_balance_paid_at' => 'nullable|string|max:255',
            'tr_owner_name' => 'nullable|string|max:255',
            'tr_owner_phone' => 'nullable|string|max:255',
            'tr_owner_address' => 'nullable|string|max:1000',
            'tr_owner_bank_account_no' => 'nullable|string|max:255',
            'tr_owner_pan_no' => 'nullable|string|max:255',
            'tr_driver_name' => 'nullable|string|max:255',
            'tr_driver_phone' => 'nullable|string|max:255',
            'tr_driver_address' => 'nullable|string|max:1000',
            'tr_driver_licence_no' => 'nullable|string|max:255',
            'tr_driver_licence_date' => 'nullable|date',
            'tr_driver_rto_address' => 'nullable|string|max:255',
            'tr_driver_valid_up_to' => 'nullable|date',
            'tr_driver_bank_account_no' => 'nullable|string|max:255',
            'tr_broker_name' => 'nullable|string|max:255',
            'tr_broker_phone' => 'nullable|string|max:255',
            'tr_broker_address' => 'nullable|string|max:1000',
            'tr_broker_pan_no' => 'nullable|string|max:255',
            'tr_broker_bank_account_no' => 'nullable|string|max:255',
            'tr_advice_date' => 'nullable|date',
            'tr_owner_profile_id' => 'nullable|integer',
            'tr_driver_profile_id' => 'nullable|integer',
            'tr_broker_profile_id' => 'nullable|integer',

            // Hisabkitabb feature v1 changes — transport receipt line
            // fields.
            'items.*.tr_consignment_number' => 'nullable|string|max:255',
            'items.*.tr_consignment_date' => 'nullable|string|max:255',
            'items.*.tr_pkg_weight' => 'nullable|string|max:255',
            'items.*.tr_pkg' => 'nullable|string|max:255',
            'items.*.tr_rate' => 'nullable|integer|min:0',
            'items.*.tr_lr_charge' => 'nullable|integer|min:0',
            'items.*.tr_dd_charge' => 'nullable|integer|min:0',
            'items.*.tr_other_charge' => 'nullable|integer|min:0',
            'items.*.tr_party_inv_no' => 'nullable|string|max:255',
            'items.*.tr_from_name' => 'nullable|string|max:255',
            'items.*.tr_to_name' => 'nullable|string|max:255',
            'items.*.tr_truck_no' => 'nullable|string|max:255',
        ];
    }

    /**
     * True when the billed customer settles in something other than the
     * company's own currency, which makes a rate mandatory.
     */
    private function foreignCurrency(): bool
    {
        $homeCurrency = CompanySetting::getSetting('currency', $this->header('company'));
        $billed = Customer::find($this->customer_id);

        if (! $homeCurrency || ! $billed) {
            return false;
        }

        return (string) $billed->currency_id !== $homeCurrency;
    }
}
