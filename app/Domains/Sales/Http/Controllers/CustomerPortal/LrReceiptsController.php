<?php

namespace App\Domains\Sales\Http\Controllers\CustomerPortal;

use App\Domains\Accounts\Models\Company;
use App\Domains\Sales\Http\Resources\CustomerPortal\LrReceiptResource;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Http\Controller;
use App\Support\Media\SafeFileName;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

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
            'status', 'invoice_number', 'from_date', 'to_date', 'orderByField', 'orderBy',
        ]);

        $page = Invoice::with(['items', 'customer', 'creator', 'taxes', 'media'])
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->where('status', '<>', Invoice::STATUS_DRAFT)
            ->applyFilters($filters)
            ->whereCustomer($customer->id)
            ->latest()
            ->paginateData($perPage);

        $received = Invoice::query()
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->where('status', '<>', Invoice::STATUS_DRAFT)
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

        return LrReceiptResource::make($receipt->load('media'));
    }

    /**
     * File a POD against the customer's own LR. This is the same media
     * collection read by the company's Related Documents and dispatch pages.
     */
    public function storePod(Request $request, Company $company, $id): JsonResponse
    {
        $receipt = $this->ownLrReceipt($company, $id);
        abort_if($receipt === null, Response::HTTP_NOT_FOUND, 'lr_receipt_not_found');

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20000'],
        ]);

        $upload = $request->file('file');
        $media = $receipt->addMedia($upload)
            ->usingFileName(SafeFileName::from($upload->getClientOriginalName()))
            ->toMediaCollection('proof_of_delivery');

        return response()->json(['data' => [
            'id' => $media->id,
            'name' => $media->file_name,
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
