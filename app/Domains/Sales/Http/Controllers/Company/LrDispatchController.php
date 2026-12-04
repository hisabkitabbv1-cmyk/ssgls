<?php

namespace App\Domains\Sales\Http\Controllers\Company;

use App\Domains\Sales\Application\LrDispatchService;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Hisabkitabb v1 — the LR dispatch board. Read only: stages follow the records.
class LrDispatchController extends Controller
{
    public function index(Request $request, LrDispatchService $dispatch): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        return response()->json(['data' => $dispatch->board((int) $request->header('company'))]);
    }
}
