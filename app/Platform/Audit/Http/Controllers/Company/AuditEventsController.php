<?php

namespace App\Platform\Audit\Http\Controllers\Company;

use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Contracts\TransportDocumentAccess;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Audit\Application\AuditTimelineService;
use App\Platform\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditEventsController extends Controller
{
    public function __construct(private readonly AuditTimelineService $timeline) {}

    public function invoice(Request $request, Invoice $invoice): JsonResponse
    {
        $this->sameCompany($request, $invoice);
        $this->authorize('view', $invoice);

        $visibility = app(TransportDocumentAccess::class)->financialVisibility($request->user(), $invoice);
        if ($visibility !== null) {
            $allowed = $invoice->type === Invoice::TYPE_LORRY_RECEIPT ? $visibility['costs'] : $visibility['revenue'];
            abort_unless($allowed, 403);
        }

        return $this->response($request, $invoice);
    }

    public function payment(Request $request, Payment $payment): JsonResponse
    {
        $this->sameCompany($request, $payment);
        $this->authorize('view', $payment);

        return $this->response($request, $payment);
    }

    private function sameCompany(Request $request, Invoice|Payment $record): void
    {
        abort_unless((int) $record->company_id === (int) $request->header('company'), 404);
    }

    private function response(Request $request, Invoice|Payment $record): JsonResponse
    {
        return response()->json($this->timeline->forSubject(
            $record,
            $request->query('cursor'),
            (int) $request->query('per_page', 25),
        ));
    }
}
