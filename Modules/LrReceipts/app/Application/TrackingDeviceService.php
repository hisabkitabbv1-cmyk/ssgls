<?php

namespace Modules\LrReceipts\Application;

use App\Platform\Audit\Application\AuditRecorder;
use Illuminate\Support\Str;
use Modules\LrReceipts\Infrastructure\Traccar\TraccarClient;
use Modules\LrReceipts\Infrastructure\Traccar\TraccarException;
use Modules\LrReceipts\Models\LorryPartyProfile;
use Modules\LrReceipts\Models\LrTrackingDevice;

class TrackingDeviceService
{
    public function __construct(
        private readonly TraccarClient $traccar,
        private readonly AuditRecorder $audit,
    ) {}

    /** @param array{label?: string|null, driver_name?: string|null, driver_phone?: string|null, driver_profile_id?: int|null} $data */
    public function register(int $companyId, array $data): LrTrackingDevice
    {
        if (! empty($data['driver_profile_id'])) {
            LorryPartyProfile::query()->forCompany($companyId)->where('type', LorryPartyProfile::DRIVER)
                ->findOrFail($data['driver_profile_id']);
        }
        $uniqueId = 'dt_'.str_replace('-', '', (string) Str::uuid());
        $label = trim((string) ($data['label'] ?? '')) ?: (trim((string) ($data['driver_name'] ?? '')) ?: 'Mobile');
        $remote = $this->traccar->createDevice($uniqueId, $label, $data['driver_phone'] ?? null);

        if (! isset($remote['id']) || ! is_numeric($remote['id'])) {
            throw new TraccarException('Traccar did not return a device id.');
        }

        $device = LrTrackingDevice::query()->create([
            'company_id' => $companyId,
            'traccar_device_id' => (int) $remote['id'],
            'unique_id' => $uniqueId,
            'label' => $label,
            'driver_name' => $data['driver_name'] ?? null,
            'driver_phone' => $data['driver_phone'] ?? null,
            'driver_profile_id' => $data['driver_profile_id'] ?? null,
            'status' => LrTrackingDevice::STATUS_ACTIVE,
        ]);

        $this->audit->action($device, 'tracking_device_registered', [], [
            'device_id' => $device->id,
            'driver_name' => $device->driver_name,
        ], 'tracking');

        return $device;
    }

    /** @return list<LrTrackingDevice> */
    public function devices(int $companyId): array
    {
        return LrTrackingDevice::query()
            ->forCompany($companyId)
            ->orderBy('label')
            ->get()
            ->all();
    }

    /** @return array<string, mixed> */
    public function present(LrTrackingDevice $device, bool $includeSetup = false): array
    {
        $data = [
            'id' => $device->id,
            'label' => $device->label,
            'driver_name' => $device->driver_name,
            'driver_phone' => $device->driver_phone,
            'driver_profile_id' => $device->driver_profile_id,
            'status' => $device->status,
            'last_position_at' => $device->last_position_at?->toIso8601String(),
        ];

        if ($includeSetup) {
            $data['setup'] = [
                'server_url' => config('services.traccar.ingest_url'),
                'device_id' => $device->unique_id,
            ];
        }

        return $data;
    }
}
