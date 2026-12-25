<?php

namespace Modules\LrReceipts\Http\Controllers;

use App\Domains\Purchases\Models\Bill;
use App\Domains\Purchases\Models\SupplierPayment;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Application\LrWorkspaceService;
use Modules\LrReceipts\Http\Requests\LrFollowUpRequest;
use Modules\LrReceipts\Http\Requests\LrWorkspaceRequest;
use Modules\LrReceipts\Support\Abilities;

class LrWorkspaceController extends Controller
{
    public function __construct(private readonly LrWorkspaceService $workspace) {}

    public function index(LrWorkspaceRequest $request): JsonResponse
    {
        $this->authorizeBoard();

        return response()->json(['data' => $this->workspace->workspace(
            (int) $request->header('company'),
            $request->user()?->getKey(),
            $request->validated('date_from'),
            $request->validated('date_to'),
            $this->capabilities($request),
        )]);
    }

    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        $this->ensureLr($invoice);
        $this->authorizeBoard();

        return response()->json(['data' => $this->workspace->detail($invoice, $request->user()?->getKey(), $this->capabilities($request))]);
    }

    public function followUp(LrFollowUpRequest $request, Invoice $invoice): JsonResponse
    {
        $this->ensureLr($invoice);
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_DISPATCH));
        $assignedTo = $request->integer('assigned_to') ?: null;

        if ($assignedTo && ! $invoice->company->users()->whereKey($assignedTo)->exists()) {
            throw ValidationException::withMessages(['assigned_to' => ['The assignee must belong to this company.']]);
        }

        $followUp = $this->workspace->saveFollowUp($invoice, $request->validated(), (int) $request->user()->getKey());

        return response()->json(['data' => $followUp]);
    }

    private function capabilities(Request $request): array
    {
        $user = $request->user();

        return [
            'manage_dispatch' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_DISPATCH)),
            'view_tracking' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_TRACKING)),
            'manage_pod' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_POD)),
            'review_pod' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::REVIEW_POD)),
            'view_documents' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_LR_RECEIPTS)),
            'view_invoice_receipts' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_INVOICE_RECEIPTS)),
            'view_lorry_receipts' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_LORRY_RECEIPTS)),
            'create_documents' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::CREATE_LR_RECEIPTS)),
            'create_invoice_receipts' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::CREATE_INVOICE_RECEIPTS)),
            'create_lorry_receipts' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::CREATE_LORRY_RECEIPTS)),
            'edit_documents' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::EDIT_LR_RECEIPTS)),
            'view_revenue' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_REVENUE)),
            'view_costs' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_COSTS)),
            'view_profitability' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_PROFITABILITY)),
            'view_financials' => $user->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_PROFITABILITY)),
            'view_bills' => $user->can('view-bill', Bill::class),
            'record_customer_payments' => $user->can('create-payment', Payment::class),
            'record_owner_payments' => $user->can('create-supplier-payment', SupplierPayment::class),
        ];
    }

    private function ensureLr(Invoice $invoice): void
    {
        abort_unless($invoice->type === Invoice::TYPE_LR_RECEIPT
            && (int) $invoice->company_id === (int) request()->header('company'), 404);
    }

    private function authorizeBoard(): void
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD));
    }
}
