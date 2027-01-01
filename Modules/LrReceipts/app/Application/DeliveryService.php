<?php

namespace Modules\LrReceipts\Application;

use App\Platform\Audit\Application\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\LrReceipts\Models\DeliveryEvent;
use Modules\LrReceipts\Models\JourneyLeg;
use Modules\LrReceipts\Models\Trip;
use Modules\LrReceipts\Models\TripStop;

class DeliveryService
{
    public function __construct(
        private readonly JourneyLegService $legs,
        private readonly AuditRecorder $audit,
    ) {}

    public function arrive(TripStop $stop, ?int $actorId): TripStop
    {
        abort_unless($stop->trip->status === Trip::DISPATCHED, 422, 'The Trip must be dispatched first.');
        if ($stop->arrived_at === null) {
            $stop->forceFill(['arrived_at' => now(), 'arrived_by' => $actorId, 'status' => TripStop::ARRIVED])->save();
            $this->audit->action($stop->trip, 'trip_stop_arrived', [], ['stop_id' => $stop->id], 'transport');
        }

        return $stop;
    }

    public function record(JourneyLeg $leg, array $data, ?int $actorId): DeliveryEvent
    {
        return DB::transaction(function () use ($leg, $data, $actorId): DeliveryEvent {
            $leg = JourneyLeg::query()->whereKey($leg->id)->lockForUpdate()->firstOrFail();
            if (! $leg->active || $leg->trip->status !== Trip::DISPATCHED) {
                throw ValidationException::withMessages(['leg' => 'Only an active leg on a Dispatched Trip can receive an outcome.']);
            }
            $outcome = $data['outcome'];
            if ($leg->destinationStop->stop_type !== TripStop::DELIVERY) {
                throw ValidationException::withMessages(['leg' => 'A transfer stop is not a final delivery stop.']);
            }
            if ($outcome !== DeliveryEvent::DELIVERED && trim((string) ($data['reason'] ?? '')) === '') {
                throw ValidationException::withMessages(['reason' => 'A reason is required for this outcome.']);
            }
            if ($outcome === DeliveryEvent::DELIVERED && trim((string) ($data['receiver_name'] ?? '')) === '') {
                throw ValidationException::withMessages(['receiver_name' => 'The receiver name is required.']);
            }

            $event = DeliveryEvent::query()->create([
                'company_id' => $leg->company_id,
                'lr_invoice_id' => $leg->lr_invoice_id,
                'journey_leg_id' => $leg->id,
                'trip_stop_id' => $leg->destination_stop_id,
                'outcome' => $outcome,
                'receiver_name' => $data['receiver_name'] ?? null,
                'receiver_phone' => $data['receiver_phone'] ?? null,
                'occurred_at' => $data['occurred_at'],
                'actor_id' => $actorId,
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'follow_up_assignee_id' => $data['follow_up_assignee_id'] ?? null,
                'follow_up_due_at' => $data['follow_up_due_at'] ?? null,
            ]);
            $this->legs->close($leg, $outcome, $outcome, $actorId, 'delivery.recorded');
            $this->completeStopIfReady($leg->destinationStop);
            $this->audit->action($leg->trip, 'delivery_recorded', [], [
                'lr_invoice_id' => $leg->lr_invoice_id,
                'outcome' => $outcome,
                'event_id' => $event->id,
            ], 'transport');

            return $event;
        });
    }

    public function bulk(TripStop $stop, array $data, ?int $actorId): array
    {
        return DB::transaction(function () use ($stop, $data, $actorId): array {
            $events = [];
            foreach ($stop->legs()->active()->whereIn('lr_invoice_id', $data['lr_ids'])->get() as $leg) {
                $events[] = $this->record($leg, $data, $actorId);
            }
            if (count($events) !== count(array_unique($data['lr_ids']))) {
                throw ValidationException::withMessages(['lr_ids' => 'Every selected LR must have an active leg at this stop.']);
            }

            return $events;
        });
    }

    private function completeStopIfReady(TripStop $stop): void
    {
        if (! $stop->legs()->active()->exists()) {
            $stop->forceFill(['status' => TripStop::COMPLETED, 'completed_at' => now()])->save();
        }
    }
}
