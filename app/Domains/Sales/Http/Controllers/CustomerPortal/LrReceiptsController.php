<?php

namespace App\Domains\Sales\Http\Controllers\CustomerPortal;

use App\Domains\Accounts\Models\Company;
use App\Domains\Sales\Http\Resources\CustomerPortal\LrReceiptResource;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Http\Controller;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Modules\LrReceipts\Application\LrPodService;
use Modules\LrReceipts\Application\TrackingQueryService;
use Modules\LrReceipts\Infrastructure\Traccar\TraccarException;

/**
 * Customer-facing LR receipts. These are transport documents, separate from
 * the invoice receipts through which the customer is actually billed.
 */
class LrReceiptsController extends Controller
{
    public function index(Request $request)
    {
        $customer = Auth::guard('customer')->user();
        abort_unless(ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, $customer->company_id), Response::HTTP_NOT_FOUND);

        $perPage = $request->has('limit') ? $request->limit : 10;
        $filters = $request->only([
            'status', 'invoice_number', 'consignee_name', 'from_date', 'to_date', 'orderByField', 'orderBy',
        ]);

        $page = Invoice::with(['items', 'customer', 'consigneeCustomer', 'creator', 'taxes', 'media'])
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->applyFilters($filters)
            ->whereCustomer($customer->id)
            ->latest()
            ->paginateData($perPage);

        $received = Invoice::query()
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->whereCustomer($customer->id)
            ->count();

        return LrReceiptResource::collection($page)
            ->additional(['meta' => ['lrReceiptTotalCount' => $received]]);
    }

    public function show(Company $company, $id)
    {
        abort_unless(ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, $company->id), Response::HTTP_NOT_FOUND);

        $receipt = $company->invoices()
            ->whereCustomer(Auth::guard('customer')->id())
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->where('id', $id)
            ->first();

        if ($receipt === null) {
            return response()->json(['error' => 'lr_receipt_not_found'], Response::HTTP_NOT_FOUND);
        }

        return LrReceiptResource::make($receipt->load('media', 'consigneeCustomer'));
    }

    /**
     * Latest customer-safe locations for the contact's in-transit LRs. The
     * route company and authenticated customer are both mandatory scopes.
     */
    public function tracking(Company $company, TrackingQueryService $queries): JsonResponse
    {
        abort_unless(ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, $company->id), Response::HTTP_NOT_FOUND);

        try {
            return response()->json(['data' => $queries->forCustomer(
                $company->id,
                (int) Auth::guard('customer')->id(),
            )])->header('Cache-Control', 'private, no-store');
        } catch (TraccarException $exception) {
            report($exception);

            return response()->json(
                ['message' => 'The tracking service is unavailable.'],
                $exception->httpStatus(),
            );
        }
    }

    /**
     * File a POD against the customer's own LR. This is the same media
     * collection read by the company's Related Documents and dispatch pages.
     */
    public function storePod(Request $request, Company $company, $id, LrPodService $pods): JsonResponse
    {
        $receipt = $this->ownLrReceipt($company, $id);
        abort_if($receipt === null, Response::HTTP_NOT_FOUND, 'lr_receipt_not_found');

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20000'],
        ]);

        $media = $pods->attachCustomer($receipt, $request->file('file'), (int) $request->user()->getKey());

        return response()->json(['data' => [
            'id' => $media->id,
            'name' => $media->file_name,
            'status' => 'PENDING',
            'url' => "/api/v1/{$company->slug}/customer/lr-receipts/{$receipt->id}/pod/{$media->id}",
        ]], Response::HTTP_CREATED);
    }

    public function showPod(Company $company, $id, int $media)
    {
        $receipt = $this->ownLrReceipt($company, $id);
        abort_if($receipt === null, Response::HTTP_NOT_FOUND, 'lr_receipt_not_found');

        $file = $receipt->getMedia('proof_of_delivery')->firstWhere('id', $media);
        abort_if($file === null, Response::HTTP_NOT_FOUND);

        return Storage::disk($file->disk)->download(
            $file->getPathRelativeToRoot(),
            $file->file_name,
            ['Cache-Control' => 'private, no-store'],
        );
    }

    private function ownLrReceipt(Company $company, $id): ?Invoice
    {
        abort_unless(ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, $company->id), Response::HTTP_NOT_FOUND);

        return $company->invoices()
            ->whereCustomer(Auth::guard('customer')->id())
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->where('id', $id)
            ->first();
    }
}
