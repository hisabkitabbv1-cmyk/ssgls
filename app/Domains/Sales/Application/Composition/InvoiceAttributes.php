<?php

namespace App\Domains\Sales\Application\Composition;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Sales\Models\Invoice;
use App\Support\DocumentTotals;
use App\Support\MoneyConversion;
use Illuminate\Support\Arr;

/**
 * The stored attributes of an invoice, built from what the invoice form
 * submits. The write request and the server-side composer both come through
 * here, so an invoice is stored the same way whoever wrote it.
 */
final class InvoiceAttributes
{
    /**
     * Validated HisabKitabb document fields stored alongside the ordinary
     * invoice attributes. Keep this explicit so the upstream mass-assignment
     * boundary also covers every transport receipt write.
     */
    private const TRANSPORT_INPUT_FIELDS = [
        'consignee_customer_id',
        'lr_trip_id',
        'tr_actual_weight',
        'tr_advance_amount',
        'tr_advance_bank',
        'tr_advance_cash_cheque_no',
        'tr_advance_on',
        'tr_advance_payment_method_id',
        'tr_advice_date',
        'tr_balance_amount',
        'tr_balance_payable_at',
        'tr_basic_freight',
        'tr_bill_id',
        'tr_body_type',
        'tr_broker_address',
        'tr_broker_bank_account_no',
        'tr_broker_name',
        'tr_broker_pan_no',
        'tr_broker_phone',
        'tr_broker_profile_id',
        'tr_charged_weight',
        'tr_chasis_no',
        'tr_colour',
        'tr_delivery_at',
        'tr_description_goods',
        'tr_detention_amount',
        'tr_docket_charge',
        'tr_door_delivery',
        'tr_driver_address',
        'tr_driver_bank_account_no',
        'tr_driver_licence_date',
        'tr_driver_licence_no',
        'tr_driver_name',
        'tr_driver_phone',
        'tr_driver_profile_id',
        'tr_driver_rto_address',
        'tr_driver_valid_up_to',
        'tr_engine_no',
        'tr_eway_bill_no',
        'tr_extra_hire_amount',
        'tr_final_amount_paid',
        'tr_final_balance_on',
        'tr_final_balance_paid_at',
        'tr_final_bank',
        'tr_final_cash_cheque_no',
        'tr_final_other_amount',
        'tr_final_paid_to',
        'tr_final_payment_method_id',
        'tr_fov',
        'tr_from_name',
        'tr_goods_value',
        'tr_gst_payable_by',
        'tr_hamali',
        'tr_hsn_code',
        'tr_less_advance_other_branch_amount',
        'tr_less_deduction_claims_amount',
        'tr_loaded_by',
        'tr_local_collection',
        'tr_lorry_hire_amount',
        'tr_lorry_no',
        'tr_make',
        'tr_mode_of_payment',
        'tr_net_amount',
        'tr_net_amount_payable',
        'tr_no_of_articles',
        'tr_no_of_packages',
        'tr_no_of_pages',
        'tr_other_charge',
        'tr_other_charges_amount',
        'tr_owner_address',
        'tr_owner_bank_account_no',
        'tr_owner_name',
        'tr_owner_pan_no',
        'tr_owner_phone',
        'tr_owner_profile_id',
        'tr_packing',
        'tr_paid_to',
        'tr_party_invoice_no',
        'tr_pod_required',
        'tr_received_no_bilties',
        'tr_regd_at',
        'tr_time',
        'tr_to_name',
        'tr_truck_no',
        'tr_vehicle_model',
    ];

    /**
     * Totals are recomputed from the submitted lines (GHSA-8c69): whatever
     * sub_total / total / tax the client sent is discarded. The document is
     * always denominated in the customer's currency, and it is never allowed
     * to declare itself a credit note: those are minted by the credit-note
     * service alone.
     *
     * @param  array<string, mixed>  $input  the form's submission; items, taxes and custom fields are stored apart
     * @return array<string, mixed>
     */
    public static function fromInput(array $input, int|string|null $companyId, ?int $creatorId): array
    {
        $rate = CompanySetting::getSetting('currency', $companyId) != ($input['currency_id'] ?? null)
            ? ($input['exchange_rate'] ?? null)
            : 1;

        $perItemTax = CompanySetting::getSetting('tax_per_item', $companyId) ?? 'NO';
        $perItemDiscount = CompanySetting::getSetting('discount_per_item', $companyId) ?? 'NO';
        $discountVal = $input['discount_val'] ?? null;

        $sums = DocumentTotals::compute(
            $input['items'] ?? [],
            $input['taxes'] ?? [],
            $discountVal,
            $perItemTax,
            (bool) ($input['tax_included'] ?? false),
            $perItemDiscount
        );

        // Hisabkitabb feature v1 changes — a lorry receipt (challan) carries
        // no lines, so its document amount is the net amount payable the
        // form holds on the document itself.
        if (($input['type'] ?? null) === Invoice::TYPE_LORRY_RECEIPT
            && empty($input['items'])
            && isset($input['tr_net_amount_payable'])
        ) {
            $sums['sub_total'] = (int) $input['tr_net_amount_payable'];
            $sums['total'] = (int) $input['tr_net_amount_payable'];
        }

        return array_merge(Arr::only($input, [
            'invoice_date',
            'due_date',
            'invoice_number',
            'reminders_paused',
            'payment_link',
            'customer_id',
            'template_name',
            'reference_number',
            'notes',
            'discount',
            'discount_type',
            'discount_val',
            'tax_included',
            'sales_tax_type',
            'sales_tax_address_type',
        ]), Arr::only($input, self::TRANSPORT_INPUT_FIELDS), [
            'creator_id' => $creatorId,
            // Hisabkitabb feature v1 changes — a receipt document keeps the
            // type the request declared; anything else stays a plain invoice,
            // and a credit note can still only be minted by its own service.
            'type' => in_array($input['type'] ?? null, Invoice::RECEIPT_TYPES, true)
                ? $input['type']
                : Invoice::TYPE_INVOICE,
            'related_invoice_id' => null,
            'credit_reason' => null,
            'status' => array_key_exists('invoiceSend', $input) ? Invoice::STATUS_SENT : Invoice::STATUS_DRAFT,
            'paid_status' => Invoice::STATUS_UNPAID,
            'company_id' => $companyId,
            'tax_per_item' => $perItemTax,
            'discount_per_item' => $perItemDiscount,
            'sub_total' => $sums['sub_total'],
            'total' => $sums['total'],
            'tax' => $sums['tax'],
            'due_amount' => $sums['total'],
            'sent' => (bool) ($input['sent'] ?? false),
            'viewed' => (bool) ($input['viewed'] ?? false),
            'exchange_rate' => $rate,
            'base_total' => MoneyConversion::toBaseMinor($sums['total'], $rate),
            'base_discount_val' => MoneyConversion::toBaseMinor($discountVal, $rate),
            'base_sub_total' => MoneyConversion::toBaseMinor($sums['sub_total'], $rate),
            'base_tax' => MoneyConversion::toBaseMinor($sums['tax'], $rate),
            'base_due_amount' => MoneyConversion::toBaseMinor($sums['total'], $rate),
            'currency_id' => Customer::find($input['customer_id'] ?? null)->currency_id,
        ]);
    }
}
