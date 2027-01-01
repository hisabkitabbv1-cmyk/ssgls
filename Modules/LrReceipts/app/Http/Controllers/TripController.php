<?php

namespace Modules\LrReceipts\Http\Controllers;

use App\Domains\Accounts\Models\CompanySetting;
use App\Platform\Http\Controller;
use Illuminate\Http\Request;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Application\DispatchBoardQuery;
use Modules\LrReceipts\Application\TrackingQueryService;
use Modules\LrReceipts\Application\TripAssignmentService;
use Modules\LrReceipts\Application\TripDispatchService;
use Modules\LrReceipts\Application\TripExpenseService;
use Modules\LrReceipts\Application\TripFinanceQuery;
use Modules\LrReceipts\Application\TripQuery;
use Modules\LrReceipts\Application\TripService;
use Modules\LrReceipts\Http\Requests\TripAssignmentRequest;
use Modules\LrReceipts\Http\Requests\TripCancelRequest;
use Modules\LrReceipts\Http\Requests\TripExpenseRequest;
use Modules\LrReceipts\Http\Requests\TripIndexRequest;
use Modules\LrReceipts\Http\Requests\TripRequest;
use Modules\LrReceipts\Http\Requests\TripStopsRequest;
use Modules\LrReceipts\Models\Trip;
use Modules\LrReceipts\Support\Abilities;
use Modules\LrReceipts\Transformers\DispatchCardResource;
use Modules\LrReceipts\Transformers\LorryPrefillResource;
use Modules\LrReceipts\Transformers\TripFinanceResource;
use Modules\LrReceipts\Transformers\TripLorryDetailsResource;
use Modules\LrReceipts\Transformers\TripResource;

class TripController extends Controller
{
    public function __construct(
        private readonly TripService $trips,
        private readonly TripAssignmentService $assignmentsService,
        private readonly TripQuery $queries,
        private readonly TripDispatchService $dispatch,
        private readonly TripExpenseService $expenses,
        private readonly TrackingQueryService $tracking,
    ) {}

    public function index(TripIndexRequest $request)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD));

        $companyId = $this->company($request);
        $period = $request->reportingPeriod(CompanySetting::getSetting('fiscal_year', $companyId));
        $paginator = $this->queries->paginate($companyId, $request->validated(), $period);

        if ($request->user()?->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_TRACKING))) {
            $statuses = $this->tracking->trackingStatusesForTrips($paginator->getCollection());
            foreach ($paginator->getCollection() as $trip) {
                $trip->setAttribute('tracking_status', $statuses[(int) $trip->id] ?? null);
            }
        }

        return TripResource::collection($paginator)
            ->additional(['meta' => ['period' => ['from' => $period->from(), 'to' => $period->to()]]]);
    }

    public function store(TripRequest $request)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRIPS));
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::CREATE_LORRY_RECEIPTS));
        $trip = $this->trips->create($this->company($request), $request->validated(), $request->user()->id);

        return new TripResource($this->queries->detail($trip));
    }

    public function show(Request $request, int $trip): TripResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD));

        return new TripResource($this->queries->detail($this->trip($request, $trip)));
    }

    public function cards(Request $request, int $trip, DispatchBoardQuery $query)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD));
        $trip = $this->trip($request, $trip);

        return DispatchCardResource::collection($query->forTrip($trip));
    }

    public function hisabkitabb(Request $request, int $trip, TripFinanceQuery $query): TripFinanceResource
    {
        $abilities = [Abilities::VIEW_TRANSPORT_REVENUE, Abilities::VIEW_TRANSPORT_COSTS, Abilities::VIEW_TRANSPORT_PROFITABILITY];
        $allowed = collect($abilities)->contains(fn (string $ability): bool => $request->user()->can(Registry::abilityId(Abilities::SLUG, $ability)));
        abort_unless($allowed, 403);

        return new TripFinanceResource($query->detail($this->trip($request, $trip)));
    }

    public function update(TripRequest $request, int $trip): TripResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRIPS));
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::EDIT_LORRY_RECEIPTS));
        $planned = $this->trip($request, $trip);
        if (! $planned->lorry_invoice_id) {
            $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::CREATE_LORRY_RECEIPTS));
        }
        $trip = $this->trips->update($planned, $request->validated(), $request->user()->id);

        return new TripResource($this->queries->detail($trip));
    }

    public function dispatchTrip(Request $request, int $trip): TripResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRIPS));

        return new TripResource($this->dispatch->dispatch($this->trip($request, $trip), $request->user()->id));
    }

    public function complete(Request $request, int $trip): TripResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRIPS));

        return new TripResource($this->dispatch->complete($this->trip($request, $trip), $request->user()->id));
    }

    public function cancel(TripCancelRequest $request, int $trip): TripResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRIPS));

        return new TripResource($this->dispatch->cancel($this->trip($request, $trip), $request->validated('reason'), $request->user()->id));
    }

    public function stops(TripStopsRequest $request, int $trip): TripResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRIPS));
        $trip = $this->trips->updateManifest($this->trip($request, $trip), $request->validated(), $request->user()->id);

        return new TripResource($this->queries->detail($trip));
    }

    public function assignments(TripAssignmentRequest $request, int $trip): TripResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRIPS));
        $planned = $this->trip($request, $trip);
        if ($planned->lorry_invoice_id) {
            $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::EDIT_LORRY_RECEIPTS));
        }
        $trip = $this->assignmentsService->add($planned, $request->validated(), $request->user()->id);

        return new TripResource($this->queries->detail($trip));
    }

    public function lorryPrefill(Request $request, int $trip): LorryPrefillResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::CREATE_LORRY_RECEIPTS));
        $trip = $this->trip($request, $trip)->load(['vehicle.ownerProfile', 'driverProfile', 'stops', 'legs.lr']);

        return new LorryPrefillResource($trip);
    }

    public function lorryDetails(Request $request, int $trip): TripLorryDetailsResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::EDIT_LORRY_RECEIPTS));
        $trip = $this->trip($request, $trip)->load('lorryReceipt');

        return new TripLorryDetailsResource($trip);
    }

    public function storeExpense(TripExpenseRequest $request, int $trip): TripResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRIP_EXPENSES));
        $trip = $this->trip($request, $trip);
        $this->expenses->create($trip, $request->validated(), $request->user()->id);

        return new TripResource($this->queries->detail($trip));
    }

    private function trip(Request $request, int $id): Trip
    {
        return Trip::query()->forCompany($this->company($request))->findOrFail($id);
    }

    private function company(Request $request): int
    {
        return (int) $request->header('company');
    }
}
