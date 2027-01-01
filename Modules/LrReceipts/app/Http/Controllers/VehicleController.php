<?php

namespace Modules\LrReceipts\Http\Controllers;

use App\Platform\Http\Controller;
use Illuminate\Http\Request;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Application\VehicleService;
use Modules\LrReceipts\Http\Requests\VehicleRequest;
use Modules\LrReceipts\Models\Vehicle;
use Modules\LrReceipts\Support\Abilities;
use Modules\LrReceipts\Transformers\VehicleResource;

class VehicleController extends Controller
{
    public function __construct(private readonly VehicleService $vehicles) {}

    public function index(Request $request)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD));
        $query = Vehicle::query()->forCompany($this->company($request))->with('ownerProfile');
        if ($request->filled('search')) {
            $query->where('registration_number', 'like', '%'.$request->query('search').'%');
        }
        if ($request->boolean('active_only')) {
            $query->where('status', Vehicle::STATUS_ACTIVE);
        }

        return VehicleResource::collection($query->orderBy('registration_number')->paginate(100));
    }

    public function store(VehicleRequest $request)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_VEHICLES));

        return new VehicleResource($this->vehicles->save($this->company($request), $request->validated()));
    }

    public function update(VehicleRequest $request, int $vehicle)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_VEHICLES));
        $record = Vehicle::query()->forCompany($this->company($request))->findOrFail($vehicle);

        return new VehicleResource($this->vehicles->save($this->company($request), $request->validated(), $record));
    }

    private function company(Request $request): int
    {
        return (int) $request->header('company');
    }
}
