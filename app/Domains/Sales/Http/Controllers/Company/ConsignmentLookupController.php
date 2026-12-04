<?php

namespace App\Domains\Sales\Http\Controllers\Company;

use App\Domains\Sales\Application\LrLinkService;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        return response()->json([
            'data' => [[
                'lr_invoice_id' => $lr->id,
                'tr_consignment_number' => $lr->invoice_number,
                'customer_id' => $lr->customer_id,
                'consignee_customer_id' => $lr->consignee_customer_id,
                'tr_gst_payable_by' => $lr->tr_gst_payable_by,
                'tr_consignment_date' => $line?->tr_consignment_date,
                'tr_party_inv_no' => $line?->tr_party_inv_no,
                'tr_from_name' => $line?->tr_from_name,
                'tr_to_name' => $line?->tr_to_name,
                'tr_truck_no' => $line?->tr_truck_no,
                'tr_pkg' => $line?->tr_pkg,
                'tr_pkg_weight' => $line?->tr_pkg_weight,
                'tr_rate' => $line?->tr_rate,
                'tr_lr_charge' => $line?->tr_lr_charge,
                'tr_dd_charge' => $line?->tr_dd_charge,
                'tr_other_charge' => $line?->tr_other_charge,
            ]],
            'status' => $billedOn ? 'billed' : 'found',
            'billed_on' => $billedOn,
            'on_lorry' => $onLorry,
        ]);
    }
}
