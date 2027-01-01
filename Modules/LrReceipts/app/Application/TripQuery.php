<?php

namespace Modules\LrReceipts\Application;

use App\Support\ReportingPeriod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\LrReceipts\Models\Trip;

class TripQuery
{
    public const SORT_FIELDS = [
        'planned_dispatch_at' => 'lr_trips.planned_dispatch_at',
        'trip_number' => 'lr_trips.trip_number',
        'vehicle_registration_number' => 'lr_trips.vehicle_registration_number',
        'driver_name' => 'lr_trips.driver_name',
        'origin_name' => 'lr_trips.origin_name',
        'status' => 'lr_trips.status',
    ];

    public function paginate(int $companyId, array $filters, ?ReportingPeriod $period = null): LengthAwarePaginator
    {
        $query = Trip::query()->forCompany($companyId)->with([
            'vehicle',
            'driverProfile',
            'selectedDevice',
            'lorryReceipt.challanBill',
            'legs.lr.items',
            'activeLegs.lr.items',
            'trackingAssignments' => fn ($query) => $query->active()->with('device'),
        ])
            ->withCount(['legs', 'activeLegs', 'stops']);
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['search'])) {
            $search = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($query) use ($search): void {
                $query->where('trip_number', 'like', $search)
                    ->orWhere('vehicle_registration_number', 'like', $search)
                    ->orWhere('driver_name', 'like', $search)
                    ->orWhere('origin_name', 'like', $search);
            });
        }

        if ($period !== null) {
            $query->whereDate('planned_dispatch_at', '>=', $period->from())
                ->whereDate('planned_dispatch_at', '<=', $period->to());
        }

        $sortField = self::SORT_FIELDS[$filters['orderByField'] ?? ''] ?? null;
        if ($sortField !== null) {
            $query->orderBy($sortField, $filters['orderBy'] ?? 'desc')->orderByDesc('lr_trips.id');
        } else {
            $query->latest('lr_trips.id');
        }

        return $query->paginate(min(100, max(1, (int) ($filters['per_page'] ?? 10))))->withQueryString();
    }

    public function detail(Trip $trip): Trip
    {
        return $trip->load([
            'vehicle.ownerProfile',
            'driverProfile',
            'selectedDevice',
            'lorryReceipt.challanBill',
            'stops.legs.lr.customer',
            'stops.legs.lr.consigneeCustomer',
            'stops.legs.lr.items',
            'stops.legs.deliveryEvents',
            'legs.lr.customer',
            'legs.destinationStop',
            'expenses',
            'trackingAssignments.device',
        ]);
    }
}
