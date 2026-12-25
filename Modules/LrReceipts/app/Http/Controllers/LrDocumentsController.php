<?php

namespace Modules\LrReceipts\Http\Controllers;

use App\Domains\Sales\Models\Invoice;
use App\Platform\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Application\LrDocumentChainService;
use Modules\LrReceipts\Application\LrPodService;
use Modules\LrReceipts\Application\LrWorkspaceService;
use Modules\LrReceipts\Http\Requests\LrPodRequest;
use Modules\LrReceipts\Http\Requests\LrPodReviewRequest;
use Modules\LrReceipts\Support\Abilities;

/**
 * The Related Documents page of one LR receipt: its document chain and its
 * proof of delivery files.
 */
class LrDocumentsController extends Controller
{
    public function show(Invoice $invoice, LrDocumentChainService $chain, LrWorkspaceService $workspace): JsonResponse
    {
        $user = request()->user();
        $canViewDocuments = $user->can('view', $invoice);
        if (! $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD))) {
            $this->authorize('view', $invoice);
        }
        $this->ensureLr($invoice);

        $canManageDispatch = $user->can(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_DISPATCH));
        $financials = [
            'revenue' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_REVENUE)),
            'costs' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_COSTS)),
            'profitability' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_PROFITABILITY)),
        ];
        $data = $chain->for($invoice, $financials);
        $invoice->loadMissing('currency');
        $data['currency'] = $invoice->currency;
        $data['dispatch'] = $workspace->detail($invoice, $user->getKey(), ['manage_dispatch' => $canManageDispatch]);
        $data['capabilities'] = [
            'view_documents' => $canViewDocuments,
            'view_invoice_receipts' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_INVOICE_RECEIPTS)),
            'view_lorry_receipts' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_LORRY_RECEIPTS)),
            'manage_dispatch' => $canManageDispatch,
            'manage_pod' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_POD)),
            'review_pod' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::REVIEW_POD)),
            'view_revenue' => $financials['revenue'],
            'view_costs' => $financials['costs'],
            'view_profitability' => $financials['profitability'],
            'view_financials' => $financials['revenue'] && $financials['costs'],
        ];

        return response()->json(['data' => $data]);
    }

    public function storePod(LrPodRequest $request, Invoice $invoice, LrPodService $pods): JsonResponse
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_POD));
        $this->ensureLr($invoice);

        $media = $pods->attachStaff($invoice, $request->file('file'), (int) request()->user()->getKey());

        return response()->json(['data' => $pods->present($media)], 201);
    }

    public function showPod(Invoice $invoice, int $media, LrPodService $pods)
    {
        if (! request()->user()->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD))) {
            $this->authorize('view', $invoice);
        }
        $this->ensureLr($invoice);

        $file = $pods->find($invoice, $media) ?? abort(404);

        return Storage::disk($file->disk)->download(
            $file->getPathRelativeToRoot(),
            $file->file_name,
            ['Cache-Control' => 'private, no-store'],
        );
    }

    public function destroyPod(Invoice $invoice, int $media, LrPodService $pods): JsonResponse
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_POD));
        $this->ensureLr($invoice);

        $pods->remove($invoice, $media);

        return response()->json(['success' => true]);
    }

    public function reviewPod(LrPodReviewRequest $request, Invoice $invoice, int $media, LrPodService $pods): JsonResponse
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::REVIEW_POD));
        $this->ensureLr($invoice);

        $file = $pods->review(
            $invoice,
            $media,
            $request->string('status')->toString(),
            (int) $request->user()->getKey(),
            $request->input('rejection_reason'),
        );

        return response()->json(['data' => $pods->present($file)]);
    }

    private function ensureLr(Invoice $invoice): void
    {
        abort_unless($invoice->type === Invoice::TYPE_LR_RECEIPT
            && (int) $invoice->company_id === (int) request()->header('company'), 404);
    }
}
