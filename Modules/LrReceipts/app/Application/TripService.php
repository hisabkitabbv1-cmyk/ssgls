<?php

namespace Modules\LrReceipts\Application;

use App\Platform\Audit\Application\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\LrReceipts\Models\LorryPartyProfile;
use Modules\LrReceipts\Models\LrTrackingDevice;
use Modules\LrReceipts\Models\Trip;
use Modules\LrReceipts\Models\TripStop;

class TripService
{
    public function __construct(
        private readonly TripManifestService $manifest,
        private readonly TripLorryReceiptService $lorryReceipts,
        private readonly TrackingAssignmentService $tracking,
        private readonly AuditRecorder $audit,
    ) {}

    public function create(int $companyId, array $data, ?int $actorId): Trip
    {
        return DB::transaction(function () use ($companyId, $data, $actorId): Trip {
            $trip = Trip::query()->create($this->attributes($companyId, $data, $actorId));
            $trip->trip_number = 'TRIP-'.str_pad((string) $trip->id, 6, '0', STR_PAD_LEFT);
            $trip->save();
            $this->manifest->sync($trip, $data, $actorId);
            $this->lorryReceipts->sync($trip, $data, $actorId);
            $this->audit->action($trip, 'trip_created', [], ['lr_count' => count($data['lr_ids'] ?? [])], 'transport');

            return $trip;
        });
    }

    public function update(Trip $trip, array $data, ?int $actorId): Trip
    {
        return DB::transaction(function () use ($trip, $data, $actorId): Trip {
            $trip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();
            if (! in_array($trip->status, [Trip::PLANNED, Trip::DISPATCHED], true)) {
                throw ValidationException::withMessages(['status' => 'Only a Planned or Dispatched Trip can be edited.']);
            }
            $wasDispatched = $trip->status === Trip::DISPATCHED;
            $trip->fill($this->attributes((int) $trip->company_id, $data, $actorId, $trip->status))->save();
            if ($wasDispatched) {
                $this->updateDispatchedManifest($trip, $data, $actorId);
                if ($trip->selected_device_id) {
                    $this->tracking->startTrip((int) $trip->company_id, (int) $trip->id, (int) $trip->selected_device_id, (int) ($actorId ?? 0));
                } else {
                    $this->tracking->stopTrip((int) $trip->company_id, (int) $trip->id, $actorId);
                }
            } else {
                $this->manifest->sync($trip, $data, $actorId);
            }
            $this->lorryReceipts->sync($trip, $data, $actorId);
            $this->audit->action($trip, 'trip_updated', [], ['lr_count' => count($data['lr_ids'] ?? [])], 'transport');

            return $trip;
        });
    }

    public function updateManifest(Trip $trip, array $data, ?int $actorId): Trip
    {
        return DB::transaction(function () use ($trip, $data, $actorId): Trip {
            $trip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();
            if ($trip->status !== Trip::PLANNED) {
                throw ValidationException::withMessages(['status' => 'Only a Planned Trip manifest can be edited.']);
            }
            $this->manifest->sync($trip, $data, $actorId);
            if ($trip->lorry_invoice_id) {
                $this->lorryReceipts->sync($trip, null, $actorId);
            }
            $this->audit->action($trip, 'trip_manifest_updated', [], ['lr_count' => count($data['lr_ids'] ?? [])], 'transport');

            return $trip;
        });
    }

    private function updateDispatchedManifest(Trip $trip, array $data, ?int $actorId): void
    {
        $selectedIds = collect($data['lr_ids'] ?? [])->map(fn ($id): int => (int) $id)->unique()->values();
        $activeLegs = $trip->activeLegs()->with('destinationStop')->lockForUpdate()->get()->keyBy('lr_invoice_id');
        if ($activeLegs->keys()->diff($selectedIds)->isNotEmpty()) {
            throw ValidationException::withMessages(['lr_ids' => 'LRs already on a Dispatched Trip cannot be removed.']);
        }

        $details = collect($data['trip_details'] ?? [])->keyBy(fn (array $detail): int => (int) $detail['lr_id']);
        foreach ($activeLegs as $lrId => $leg) {
            $detail = $details->get((int) $lrId);
            if (! $detail) {
                continue;
            }
            $updates = [];
            foreach (['from_name', 'to_name', 'no_of_packages', 'actual_weight', 'charged_weight'] as $field) {
                if (array_key_exists($field, $detail)) {
                    $updates[$field] = $detail[$field] !== null ? (trim((string) $detail[$field]) ?: null) : null;
                }
            }
            if ($updates !== []) {
                $leg->forceFill($updates)->save();
            }
            $stop = $leg->destinationStop;
            if ($stop !== null && $stop->status === TripStop::PENDING && ! empty($updates['to_name'])
                && $stop->legs()->where('active', true)->count() === 1) {
                $stop->forceFill(['destination_name' => $updates['to_name']])->save();
            }
        }

        $newIds = $selectedIds->diff($activeLegs->keys())->values()->all();
        if ($newIds !== []) {
            $this->manifest->add($trip, ['lr_ids' => $newIds, 'trip_details' => $data['trip_details'] ?? []], $actorId);
        }
    }

    private function attributes(int $companyId, array $data, ?int $actorId, string $status = Trip::PLANNED): array
    {
        $driver = isset($data['driver_profile_id'])
            ? LorryPartyProfile::query()->forCompany($companyId)->where('type', LorryPartyProfile::DRIVER)
                ->findOrFail($data['driver_profile_id'])
            : null;
        if (! empty($data['selected_device_id'])) {
            LrTrackingDevice::query()->forCompany($companyId)->where('status', LrTrackingDevice::STATUS_ACTIVE)
                ->findOrFail($data['selected_device_id']);
        }

        return [
            'company_id' => $companyId,
            'status' => $status,
            'driver_profile_id' => $driver?->id,
            'selected_device_id' => $data['selected_device_id'] ?? null,
            'driver_name' => $driver?->name,
            'driver_phone' => $driver?->phone,
            'driver_licence_no' => $driver?->licence_no,
            'origin_name' => trim((string) ($data['origin_name'] ?? '')) ?: null,
            'origin_address' => $data['origin_address'] ?? null,
        ];
    }
}
