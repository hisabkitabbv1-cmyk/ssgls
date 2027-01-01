<?php

namespace Modules\LrReceipts\Application;

use App\Platform\Audit\Application\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\LrReceipts\Models\Trip;

class TripAssignmentService
{
    public function __construct(
        private readonly TripManifestService $manifest,
        private readonly TripLorryReceiptService $lorryReceipts,
        private readonly AuditRecorder $audit,
    ) {}

    public function add(Trip $trip, array $data, ?int $actorId): Trip
    {
        return DB::transaction(function () use ($trip, $data, $actorId): Trip {
            $trip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();
            if (! in_array($trip->status, [Trip::PLANNED, Trip::DISPATCHED], true)) {
                throw ValidationException::withMessages(['status' => 'This Trip cannot accept additional LRs.']);
            }

            $added = $this->manifest->add($trip, $data, $actorId);
            if ($trip->lorry_invoice_id) {
                $this->lorryReceipts->sync($trip, null, $actorId);
            }
            $this->audit->action($trip, 'lrs_added_to_trip', [], [
                'lr_invoice_ids' => collect($added)->pluck('lr_invoice_id')->values()->all(),
                'lr_count' => count($added),
                'trip_status' => $trip->status,
            ], 'transport');

            return $trip->fresh();
        });
    }
}
