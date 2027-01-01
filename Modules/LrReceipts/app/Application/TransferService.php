<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Models\Invoice;
use App\Platform\Audit\Application\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\LrReceipts\Models\JourneyLeg;
use Modules\LrReceipts\Models\Trip;
use Modules\LrReceipts\Models\TripStop;

class TransferService
{
    public function __construct(
        private readonly JourneyLegService $legs,
        private readonly TripLorryReceiptService $lorryReceipts,
        private readonly AuditRecorder $audit,
    ) {}

    public function transfer(Invoice $lr, array $data, ?int $actorId): JourneyLeg
    {
        return DB::transaction(function () use ($lr, $data, $actorId): JourneyLeg {
            $current = JourneyLeg::query()->forCompany((int) $lr->company_id)->where('lr_invoice_id', $lr->id)
                ->active()->lockForUpdate()->firstOrFail();
            $stop = $current->destinationStop;
            if ($stop->stop_type !== TripStop::TRANSFER || $current->trip->status !== Trip::DISPATCHED) {
                throw ValidationException::withMessages(['transfer' => 'The active leg must be at a transfer stop on a Dispatched Trip.']);
            }

            $reason = trim((string) $data['reason']);
            $this->legs->close($current, JourneyLeg::TRANSFERRED, JourneyLeg::AWAITING_TRANSFER, $actorId, 'trip.transferred', $reason);
            if (empty($data['next_trip_id'])) {
                $this->audit->action($current->trip, 'lr_awaiting_transfer', [], ['lr_invoice_id' => $lr->id, 'reason' => $reason], 'transport');

                return $current->fresh();
            }

            $nextTrip = Trip::query()->forCompany((int) $lr->company_id)->lockForUpdate()->findOrFail($data['next_trip_id']);
            if (! in_array($nextTrip->status, [Trip::PLANNED, Trip::DISPATCHED], true)) {
                throw ValidationException::withMessages(['next_trip_id' => 'The next Trip cannot accept a transfer.']);
            }
            $nextStop = TripStop::query()->forCompany((int) $lr->company_id)->where('trip_id', $nextTrip->id)
                ->findOrFail($data['next_destination_stop_id']);
            $next = $this->legs->assign($nextTrip, $lr, $nextStop, $actorId);
            if ($nextTrip->lorry_invoice_id) {
                $this->lorryReceipts->sync($nextTrip, null, $actorId);
            }
            $this->audit->action($nextTrip, 'lr_transferred_in', [], [
                'lr_invoice_id' => $lr->id,
                'previous_trip_id' => $current->trip_id,
                'reason' => $reason,
            ], 'transport');

            return $next;
        });
    }
}
