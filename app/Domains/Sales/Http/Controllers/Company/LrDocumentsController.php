<?php

namespace App\Domains\Sales\Http\Controllers\Company;

use App\Domains\Sales\Application\LrDocumentChainService;
use App\Domains\Sales\Application\LrPodService;
use App\Domains\Sales\Http\Requests\LrPodRequest;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * The Related Documents page of one LR receipt: its document chain and its
 * proof of delivery files.
 */
class LrDocumentsController extends Controller
{
    public function show(Invoice $invoice, LrDocumentChainService $chain): JsonResponse
    {
        $this->authorize('view', $invoice);
        $this->ensureLr($invoice);

        return response()->json(['data' => $chain->for($invoice)]);
    }

    public function storePod(LrPodRequest $request, Invoice $invoice, LrPodService $pods): JsonResponse
    {
        $this->authorize('update', $invoice);
        $this->ensureLr($invoice);

        $media = $pods->attach($invoice, $request->file('file'));

        return response()->json(['data' => ['id' => $media->id, 'name' => $media->file_name]], 201);
    }

    public function showPod(Invoice $invoice, int $media, LrPodService $pods)
    {
        $this->authorize('view', $invoice);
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
        $this->authorize('update', $invoice);
        $this->ensureLr($invoice);

        $file = $pods->find($invoice, $media) ?? abort(404);
        $file->delete();

        return response()->json(['success' => true]);
    }

    private function ensureLr(Invoice $invoice): void
    {
        abort_unless($invoice->type === Invoice::TYPE_LR_RECEIPT, 404);
    }
}
