<?php

namespace Modules\LrReceipts\Http\Controllers;

use App\Domains\Sales\Models\Invoice;
use App\Platform\Http\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Application\LrLinkService;
use Modules\LrReceipts\Support\Abilities;

/**
 * Backs the invoice receipt line's LR number box and the lorry receipt's LR
 * list: given an LR number, returns the LR receipt's details so the fields can
 * be filled in, and whether an invoice receipt already bills it.
 *
 * The answer is a single match or none. `status` is `found`, `not_found` or
 * `billed`; a billed LR still returns its details, with the receipt number that
 * bills it. The save repeats these checks, so this answer only shapes the
 * screen.
 */
class ConsignmentLookupController extends Controller
{
    public function __construct(private readonly LrLinkService $lrLinks) {}

    public function lookup(Request $request): JsonResponse
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_LR_RECEIPTS));

        $number = trim((string) $request->query('number', ''));

        if ($number === '') {
            return response()->json(['data' => [], 'status' => 'not_found', 'billed_on' => null]);
        }

        $lr = Invoice::query()
            ->where('company_id', (int) $request->header('company'))
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->whereRaw('lower(invoice_number) = ?', [mb_strtolower($number)])
            ->with('items')
            ->first();

        if ($lr === null) {
            return response()->json(['data' => [], 'status' => 'not_found', 'billed_on' => null]);
        }

        $billedOn = Invoice::query()
            ->where('type', Invoice::TYPE_INVOICE_RECEIPT)
            ->whereHas('items', fn ($query) => $query->where('source_lr_invoice_id', $lr->id))
            ->value('invoice_number');

        $line = $lr->items->first();

        $excludeLorry = $request->filled('exclude_lorry') ? (int) $request->query('exclude_lorry') : null;
        $onLorry = $this->lrLinks->lorryCarrying($lr->id, $excludeLorry)?->invoice_number;

        // LR Receipt forms save consignment, route, vehicle, packing and freight
        // columns on the parent Invoice header, leaving only a placeholder line on
        // invoice_items. Prefer item-level values when present, and fall back to the
        // LR header (all charges/rate in rupees, matching invoice_receipt items).
        $consignmentDate = $line?->tr_consignment_date
            ?: ($lr->invoice_date ? Carbon::parse($lr->invoice_date)->format('Y-m-d') : null);
        $pkgSummary = trim(collect([$lr->tr_no_of_articles, $lr->tr_packing])
            ->filter(fn ($v) => $v !== null && trim((string) $v) !== '')
            ->implode(' '));
        $otherHeaderParts = collect([
            $lr->tr_other_charge,
            $lr->tr_hamali,
            $lr->tr_fov,
            $lr->tr_local_collection,
        ])->filter(fn ($v) => $v !== null && $v !== '');
        $headerOtherCharge = $otherHeaderParts->isNotEmpty()
            ? $otherHeaderParts->sum(fn ($v) => (int) $v)
            : null;

        $data = [[
            'lr_invoice_id' => $lr->id,
            'tr_consignment_number' => $lr->invoice_number,
            'customer_id' => $lr->customer_id,
            'consignee_customer_id' => $lr->consignee_customer_id,
            'tr_gst_payable_by' => $lr->tr_gst_payable_by,
            'tr_consignment_date' => $consignmentDate,
            'tr_party_inv_no' => $line?->tr_party_inv_no ?: ($lr->tr_party_invoice_no ?: null),
            'tr_from_name' => $line?->tr_from_name ?: ($lr->tr_from_name ?: ($lr->tr_from_code ?: null)),
            'tr_to_name' => $line?->tr_to_name ?: ($lr->tr_to_name ?: ($lr->tr_to_code ?: null)),
            'tr_truck_no' => $line?->tr_truck_no ?: ($lr->tr_truck_no ?: null),
            'tr_pkg' => $line?->tr_pkg ?: ($pkgSummary !== '' ? $pkgSummary : null),
            'tr_pkg_weight' => $line?->tr_pkg_weight ?: ($lr->tr_charged_weight ?: ($lr->tr_actual_weight ?: null)),
            'tr_rate' => $line?->tr_rate ?? ($lr->tr_basic_freight !== null ? (int) $lr->tr_basic_freight : null),
            'tr_lr_charge' => $line?->tr_lr_charge ?? ($lr->tr_docket_charge !== null ? (int) $lr->tr_docket_charge : null),
            'tr_dd_charge' => $line?->tr_dd_charge ?? ($lr->tr_door_delivery !== null ? (int) $lr->tr_door_delivery : null),
            'tr_other_charge' => $line?->tr_other_charge ?? $headerOtherCharge,
        ]];

        if (! $request->user()->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_REVENUE))) {
            unset($data[0]['tr_rate'], $data[0]['tr_lr_charge'], $data[0]['tr_dd_charge'], $data[0]['tr_other_charge']);
        }

        return response()->json([
            'data' => $data,
            'status' => $billedOn ? 'billed' : 'found',
            'billed_on' => $billedOn,
            'on_lorry' => $onLorry,
        ]);
    }
}
