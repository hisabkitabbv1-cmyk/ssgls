<?php

namespace Modules\LrReceipts\Application;

use App\Platform\Audit\Application\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\LrReceipts\Models\DeliveryEvent;
use Modules\LrReceipts\Models\JourneyLeg;
use Modules\LrReceipts\Models\Trip;

class TripDispatchService
{
    public function __construct(
        private readonly JourneyLegService $legs,
        private readonly TrackingAssignmentService $tracking,
        private readonly AuditRecorder $audit,
    ) {}

    public function dispatch(Trip $trip, ?int $actorId): Trip
    {
        return DB::transaction(function () use ($trip, $actorId): Trip {
            $trip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();
            if ($trip->status !== Trip::PLANNED) {
                throw ValidationException::withMessages(['status' => 'Only a Planned Trip can be dispatched.']);
            }

            $trip->forceFill(['status' => Trip::DISPATCHED, 'dispatched_at' => now(), 'dispatched_by' => $actorId])->save();
            foreach ($trip->activeLegs()->lockForUpdate()->get() as $leg) {
                $leg->forceFill(['status' => JourneyLeg::IN_TRANSIT, 'dispatched_at' => now()])->save();
                $this->legs->projectStatus((int) $trip->company_id, (int) $leg->lr_invoice_id, JourneyLeg::IN_TRANSIT, $actorId, 'trip.dispatched');
            }
            if ($trip->selected_device_id) {
                $this->tracking->startTrip((int) $trip->company_id, (int) $trip->id, (int) $trip->selected_device_id, (int) $actorId);
            }
            $this->audit->action($trip, 'trip_dispatched', [], ['tracking_device_id' => $trip->selected_device_id], 'transport');

            return $trip->fresh();
        });
    }

    public function complete(Trip $trip, ?int $actorId): Trip
    {
        return DB::transaction(function () use ($trip, $actorId): Trip {
            $trip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();
            if ($trip->status !== Trip::DISPATCHED) {
                throw ValidationException::withMessages(['status' => 'Only a Dispatched Trip can be completed.']);
            }
            if ($trip->activeLegs()->exists()) {
                throw ValidationException::withMessages(['status' => 'Every active LR leg needs a final outcome before Trip completion.']);
            }

            $trip->forceFill(['status' => Trip::COMPLETED, 'completed_at' => now(), 'completed_by' => $actorId])->save();
            $this->tracking->stopTrip((int) $trip->company_id, (int) $trip->id, (int) $actorId);
            $this->audit->action($trip, 'trip_completed', [], [], 'transport');

            return $trip->fresh();
        });
    }

    public function cancel(Trip $trip, string $reason, ?int $actorId): Trip
    {
        return DB::transaction(function () use ($trip, $reason, $actorId): Trip {
            $trip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();
            if (! in_array($trip->status, [Trip::PLANNED, Trip::DISPATCHED], true)) {
                throw ValidationException::withMessages(['status' => 'This Trip cannot be cancelled.']);
            }
            $legIds = $trip->legs()->pluck('id');
            if (DeliveryEvent::query()->whereIn('journey_leg_id', $legIds)->exists()) {
                throw ValidationException::withMessages(['status' => 'A Trip with recorded delivery outcomes cannot be cancelled.']);
            }

            foreach ($trip->activeLegs()->lockForUpdate()->get() as $leg) {
                $awaiting = JourneyLeg::query()->where('lr_invoice_id', $leg->lr_invoice_id)->whereKeyNot($leg->id)
                    ->where('status', JourneyLeg::TRANSFERRED)->exists();
                $this->legs->close($leg, JourneyLeg::CANCELLED, $awaiting ? JourneyLeg::AWAITING_TRANSFER : 'BOOKED', $actorId, 'trip.cancelled', $reason);
            }
            $trip->forceFill([
                'status' => Trip::CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $actorId,
                'cancellation_reason' => $reason,
            ])->save();
            $this->tracking->stopTrip((int) $trip->company_id, (int) $trip->id, (int) $actorId);
            $this->audit->action($trip, 'trip_cancelled', [], ['reason' => $reason], 'transport');

            return $trip->fresh();
        });
    }
}
