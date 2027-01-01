<?php

namespace App\Support;

use Illuminate\Support\Arr;

/**
 * What a line item, a tax or an address may carry when it is written.
 *
 * The rows of a document arrive as nested arrays and are saved as they are, so
 * everything that decides whose row it is has to stay out of them: the document
 * it hangs from is set by the relation, the company by the caller.
 */
class RequestRows
{
    private const ITEM = [
        'item_id',
        'name',
        'description',
        'unit_name',
        'price',
        'quantity',
        'discount_type',
        'discount',
        'discount_val',
        'tax',
        'total',
        // Written by the caller, never taken from the request.
        'company_id',
        'exchange_rate',
        'base_price',
        'base_discount_val',
        'base_tax',
        'base_total',
    ];

    private const TRANSPORT_ITEM = [
        'tr_consignment_number',
        'tr_consignment_date',
        'tr_pkg_weight',
        'tr_pkg',
        'tr_rate',
        'tr_lr_charge',
        'tr_dd_charge',
        'tr_other_charge',
        'tr_party_inv_no',
        'tr_from_name',
        'tr_to_name',
        'tr_truck_no',
        // Set by LrLinkService after its company, customer and billing checks.
        'source_lr_invoice_id',
    ];

    private const QUOTATION_ITEM = [
        'tr_station_name',
        'tr_rate_9mt',
        'tr_rate_10mt',
        'tr_rate_12mt',
        'tr_rate_15mt',
        'tr_rate_18mt',
        'tr_rate_24mt',
        'tr_rate_30mt',
    ];

    private const TAX = [
        'tax_type_id',
        'name',
        'amount',
        'percent',
        'compound_tax',
        'calculation_type',
        'fixed_amount',
        // Written by the caller, never taken from the request.
        'company_id',
        'exchange_rate',
        'base_amount',
        'currency_id',
    ];

    private const ADDRESS = [
        'name',
        'address_street_1',
        'address_street_2',
        'city',
        'state',
        'country_id',
        'zip',
        'phone',
        'fax',
    ];

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function item(array $row): array
    {
        return Arr::only($row, array_merge(self::ITEM, self::TRANSPORT_ITEM, self::QUOTATION_ITEM));
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function tax(array $row): array
    {
        return Arr::only($row, self::TAX);
    }

    /**
     * @return array<string, mixed>
     */
    public static function address(mixed $address): array
    {
        return is_array($address) ? Arr::only($address, self::ADDRESS) : [];
    }
}
