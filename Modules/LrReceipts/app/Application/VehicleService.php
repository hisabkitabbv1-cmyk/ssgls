<?php

namespace Modules\LrReceipts\Application;

use App\Platform\Audit\Application\AuditRecorder;
use Modules\LrReceipts\Models\LorryPartyProfile;
use Modules\LrReceipts\Models\Vehicle;

class VehicleService
{
    public function __construct(private readonly AuditRecorder $audit) {}

    public function save(int $companyId, array $data, ?Vehicle $vehicle = null): Vehicle
    {
        if (! empty($data['owner_profile_id'])) {
            LorryPartyProfile::query()->forCompany($companyId)->findOrFail($data['owner_profile_id']);
        }

        $data['registration_number'] = mb_strtoupper(trim((string) $data['registration_number']));
        $vehicle ??= new Vehicle;
        $vehicle->fill([...$data, 'company_id' => $companyId])->save();

        $this->audit->action($vehicle, $vehicle->wasRecentlyCreated ? 'vehicle_registered' : 'vehicle_updated', [], [
            'registration_number' => $vehicle->registration_number,
        ], 'transport');

        return $vehicle->load('ownerProfile');
    }
}
