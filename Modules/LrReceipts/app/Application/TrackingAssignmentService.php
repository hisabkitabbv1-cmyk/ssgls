<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Models\Invoice;
use App\Platform\Audit\Application\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\LrReceipts\Models\LrTrackingAssignment;
use Modules\LrReceipts\Models\LrTrackingDevice;
use Modules\LrReceipts\Models\Trip;

class TrackingAssignmentService
{
    public function __construct(private readonly AuditRecorder $audit) {}

    public function start(int $companyId, int $lorryId, int $deviceId, int $actorId): LrTrackingAssignment
    {
        $lorry = $this->lorry($companyId, $lorryId);
        $device = LrTrackingDevice::query()
            ->forCompany($companyId)
            ->where('status', LrTrackingDevice::STATUS_ACTIVE)
            ->findOrFail($deviceId);
        $previousDeviceId = null;

        $assignment = DB::transaction(function () use ($companyId, $lorry, $device, $actorId, &$previousDeviceId): LrTrackingAssignment {
            $existing = LrTrackingAssignment::query()
                ->forCompany($companyId)
                ->active()
                ->where('lorry_invoice_id', $lorry->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ((int) $existing->device_id === (int) $device->id) {
                    return $existing;
                }

                $previousDeviceId = (int) $existing->device_id;
                $existing->forceFill(['ended_at' => now(), 'ended_by' => $actorId])->save();
            }

            $deviceBusy = LrTrackingAssignment::query()
                ->forCompany($companyId)
                ->active()
                ->where('device_id', $device->id)
                ->lockForUpdate()
                ->exists();

            if ($deviceBusy) {
                throw ValidationException::withMessages(['device_id' => 'This device is already assigned to another active Lorry.']);
            }

            return LrTrackingAssignment::query()->create([
                'company_id' => $companyId,
                'device_id' => $device->id,
                'lorry_invoice_id' => $lorry->id,
                'started_by' => $actorId,
                'started_at' => now(),
            ]);
        });

        if ($assignment->wasRecentlyCreated) {
            $this->audit->action($lorry, 'tracking_started', [], [
                'assignment_id' => $assignment->id,
                'device_id' => $device->id,
                'device_label' => $device->label,
            ], 'tracking');
        }
        if ($previousDeviceId !== null) {
            $this->audit->action($lorry, 'tracking_device_changed', [], [
                'assignment_id' => $assignment->id,
                'previous_device_id' => $previousDeviceId,
                'device_id' => $device->id,
                'device_label' => $device->label,
            ], 'tracking');
        }

        return $assignment->load('device');
    }

    public function stop(int $companyId, int $lorryId, int $actorId): LrTrackingAssignment
    {
        $lorry = $this->lorry($companyId, $lorryId);

        $assignment = DB::transaction(function () use ($companyId, $lorry, $actorId): LrTrackingAssignment {
            $assignment = LrTrackingAssignment::query()
                ->forCompany($companyId)
                ->active()
                ->where('lorry_invoice_id', $lorry->id)
                ->lockForUpdate()
                ->firstOrFail();

            $assignment->forceFill(['ended_at' => now(), 'ended_by' => $actorId])->save();

            return $assignment;
        });

        $this->audit->action($lorry, 'tracking_stopped', [], [
            'assignment_id' => $assignment->id,
            'device_id' => $assignment->device_id,
        ], 'tracking');

        return $assignment;
    }

    public function startTrip(int $companyId, int $tripId, int $deviceId, int $actorId): LrTrackingAssignment
    {
        $trip = Trip::query()->forCompany($companyId)->findOrFail($tripId);
        $device = LrTrackingDevice::query()->forCompany($companyId)
            ->where('status', LrTrackingDevice::STATUS_ACTIVE)->findOrFail($deviceId);

        $assignment = DB::transaction(function () use ($companyId, $trip, $device, $actorId): LrTrackingAssignment {
            $existing = LrTrackingAssignment::query()->forCompany($companyId)->active()
                ->where('trip_id', $trip->id)->lockForUpdate()->first();
            if ($existing !== null) {
                if ((int) $existing->device_id === (int) $device->id) {
                    return $existing;
                }
                $existing->forceFill(['ended_at' => now(), 'ended_by' => $actorId])->save();
            }

            $busy = LrTrackingAssignment::query()->forCompany($companyId)->active()
                ->where('device_id', $device->id)->lockForUpdate()->exists();
            if ($busy) {
                throw ValidationException::withMessages(['selected_device_id' => 'This phone is already assigned to another active Trip.']);
            }

            return LrTrackingAssignment::query()->create([
                'company_id' => $companyId,
                'device_id' => $device->id,
                'trip_id' => $trip->id,
                'lorry_invoice_id' => null,
                'started_by' => $actorId,
                'started_at' => now(),
            ]);
        });

        $this->audit->action($trip, 'tracking_started', [], [
            'assignment_id' => $assignment->id,
            'device_id' => $device->id,
            'device_label' => $device->label,
        ], 'tracking');

        return $assignment->load('device');
    }

    public function stopTrip(int $companyId, int $tripId, ?int $actorId): ?LrTrackingAssignment
    {
        $trip = Trip::query()->forCompany($companyId)->findOrFail($tripId);
        $assignment = LrTrackingAssignment::query()->forCompany($companyId)->active()
            ->where('trip_id', $trip->id)->lockForUpdate()->first();
        if ($assignment === null) {
            return null;
        }
        $assignment->forceFill(['ended_at' => now(), 'ended_by' => $actorId])->save();
        $this->audit->action($trip, 'tracking_stopped', [], ['assignment_id' => $assignment->id], 'tracking');

        return $assignment;
    }

    private function lorry(int $companyId, int $lorryId): Invoice
    {
        return Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)
            ->findOrFail($lorryId);
    }
}
