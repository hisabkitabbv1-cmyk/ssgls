<?php

namespace Modules\LrReceipts\Http\Controllers;

use App\Platform\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Application\LrDispatchService;
use Modules\LrReceipts\Support\Abilities;

// Hisabkitabb v1 — the LR dispatch board. Read only: stages follow the records.
class LrDispatchController extends Controller
{
    public function index(Request $request, LrDispatchService $dispatch): JsonResponse
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD));

        return response()->json(['data' => $dispatch->board((int) $request->header('company'), $request->user()?->getKey())]);
    }
}
