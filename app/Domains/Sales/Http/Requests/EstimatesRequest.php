<?php

namespace App\Domains\Sales\Http\Requests;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Metadata\Http\Requests\Concerns\ValidatesCustomFields;
use App\Domains\Sales\Application\Composition\EstimateAttributes;
use App\Domains\Sales\Models\Estimate;
use App\Platform\Pdf\Rules\PdfTemplateExists;
use App\Rules\BelongsToCompany;
use App\Support\Http\ChecksForUpdate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;

/**
 * Validates the estimate write surface and assembles the attributes the service
 * layer persists. Money arrives as integer minor units.
 */
class EstimatesRequest extends FormRequest
{
    use ChecksForUpdate;
    use Concerns\ValidatesDocumentTaxPlaceholders;
    use ValidatesCustomFields;

    /**
     * Gatekeeping happens in the controller, against the estimate itself.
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
            'estimate_date' => 'required',
            'expiry_date' => 'nullable',
            'customer_id' => ['required', new BelongsToCompany('customers', $this->header('company'))],
            'estimate_number' => ['required', $this->uniqueNumber()],
            'exchange_rate' => $this->foreignCurrency() ? 'required' : 'nullable',
            'discount' => 'numeric|required',
            'discount_val' => 'integer|required',
            'sub_total' => 'integer|required',
            'total' => 'integer|numeric|max:999999999999|required',
            'tax' => 'required',
            'template_name' => ['required', new PdfTemplateExists('estimate')],
            'items' => 'required|array',
            'items.*.description' => 'nullable',
            'items.*' => 'required|max:255',
            'items.*.name' => 'required',
            'items.*.quantity' => 'numeric|required',
            'items.*.price' => 'integer|required',
            'items.*.item_id' => ['nullable', new BelongsToCompany('items', $this->header('company'))],
            'items.*.taxes' => ['sometimes', 'array'],
            'items.*.taxes.*.tax_type_id' => ['nullable', new BelongsToCompany('tax_types', $this->header('company'))],
            'taxes' => ['sometimes', 'array'],
            'taxes.*.tax_type_id' => ['nullable', new BelongsToCompany('tax_types', $this->header('company'))],
            // Hisabkitabb feature v1 — a quotation (an estimate carrying the
            // quotation template) is a rate card: every line names a station
            // and holds one reference rate per vehicle capacity, while the
            // billable figures stay at zero.
            'tr_quotation_subject' => 'nullable|string|max:255',
            'tr_validity_days' => 'nullable|integer|min:0|max:65535',
            'tr_payment_terms' => 'nullable|string',
            'tr_delivery_terms' => 'nullable|string',
            'items.*.tr_station_name' => 'nullable|string|max:255',
            'items.*.tr_rate_9mt' => 'nullable|integer|min:0',
            'items.*.tr_rate_10mt' => 'nullable|integer|min:0',
            'items.*.tr_rate_12mt' => 'nullable|integer|min:0',
            'items.*.tr_rate_15mt' => 'nullable|integer|min:0',
            'items.*.tr_rate_18mt' => 'nullable|integer|min:0',
            'items.*.tr_rate_24mt' => 'nullable|integer|min:0',
            'items.*.tr_rate_30mt' => 'nullable|integer|min:0',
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
    public function getEstimatePayload(): array
    {
        return EstimateAttributes::fromInput($this->all(), $this->header('company'), $this->user()?->id);
    }

    /**
     * Numbers are unique inside a company; on a replace the estimate being
     * written is exempt from its own number.
     */
    private function uniqueNumber(): Unique
    {
        $rule = Rule::unique('estimates')->where('company_id', $this->header('company'));

        // Hisabkitabb feature v1 — a quotation keeps its own number series on
        // the estimates table, so uniqueness is scoped to the document kind
        // being written: a quotation "QTN-1" never collides with an estimate
        // numbered the same.
        if ($this->input('template_name') === 'quotation') {
            $rule->where('template_name', 'quotation');
        } else {
            $rule->whereNot('template_name', 'quotation');
        }

        return $this->isUpdate()
            ? $rule->ignore($this->route('estimate')->id)
            : $rule;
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
