<?php

namespace Modules\LrReceipts\Http\Controllers;

use App\Platform\Http\Controller;
use Illuminate\Http\Request;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Application\TrackingAssignmentService;
use Modules\LrReceipts\Application\TrackingQueryService;
use Modules\LrReceipts\Http\Requests\TrackingAssignmentRequest;
use Modules\LrReceipts\Http\Requests\TrackingHistoryRequest;
use Modules\LrReceipts\Infrastructure\Traccar\TraccarException;
use Modules\LrReceipts\Models\Trip;
use Modules\LrReceipts\Support\Abilities;

class TripTrackingController extends Controller
{
    public function __construct(
        private readonly TrackingAssignmentService $assignments,
        private readonly TrackingQueryService $queries,
    ) {}

    public function live(Request $request)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_TRACKING));

        try {
            return response()->json(['data' => $this->queries->liveTrips((int) $request->header('company'))]);
        } catch (TraccarException $exception) {
            report($exception);

            return response()->json(['message' => 'The tracking service is unavailable.'], $exception->httpStatus());
        }
    }

    public function show(Request $request, int $trip)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_TRACKING));
        $trip = Trip::query()->forCompany((int) $request->header('company'))->findOrFail($trip);

        return response()->json(['data' => $this->queries->tripTracking($trip)]);
    }

    public function start(TrackingAssignmentRequest $request, int $trip)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRANSPORT_TRACKING));
        $trip = Trip::query()->forCompany((int) $request->header('company'))->findOrFail($trip);

        $assignment = $this->assignments->startTrip(
            (int) $trip->company_id, (int) $trip->id, (int) $request->validated('device_id'), (int) $request->user()->id,
        );

        return response()->json(['data' => [
            'id' => $assignment->id,
            'trip_id' => $assignment->trip_id,
            'started_at' => $assignment->started_at,
            'device' => ['id' => $assignment->device->id, 'label' => $assignment->device->label],
        ]], 201);
    }

    public function stop(Request $request, int $trip)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRANSPORT_TRACKING));
        $trip = Trip::query()->forCompany((int) $request->header('company'))->findOrFail($trip);

        return response()->json(['data' => $this->assignments->stopTrip((int) $trip->company_id, (int) $trip->id, (int) $request->user()->id)]);
    }

    public function history(TrackingHistoryRequest $request, int $trip)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_TRACKING));
        $trip = Trip::query()->forCompany((int) $request->header('company'))->findOrFail($trip);

        try {
            return response()->json(['data' => $this->queries->tripHistory($trip, $request->validated('from'), $request->validated('to'))]);
        } catch (TraccarException $exception) {
            report($exception);

            return response()->json(['message' => 'The tracking service is unavailable.'], $exception->httpStatus());
        }
    }
}
