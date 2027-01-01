<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Modules\LrReceipts\Infrastructure\Traccar\TraccarClient;
use Modules\LrReceipts\Infrastructure\Traccar\TraccarException;
use Modules\LrReceipts\Models\JourneyLeg;
use Modules\LrReceipts\Models\LorryReceiptLrLink;
use Modules\LrReceipts\Models\LrTrackingAssignment;
use Modules\LrReceipts\Models\LrTrackingDevice;
use Modules\LrReceipts\Models\Trip;

class TrackingQueryService
{
    public function __construct(private readonly TraccarClient $traccar) {}

    /** @return array<string, mixed> */
    public function live(int $companyId, bool $canManage): array
    {
        $assignments = LrTrackingAssignment::query()
            ->forCompany($companyId)->active()->with(['device', 'lorry'])->get();
        $trackedLorryIds = $assignments->pluck('lorry_invoice_id')->map(fn ($id): int => (int) $id);
        $untrackedIds = LorryReceiptLrLink::query()
            ->forCompany($companyId)
            ->join('lr_dispatch_entries', 'lr_dispatch_entries.invoice_id', '=', 'lorry_receipt_lr_links.lr_invoice_id')
            ->where('lr_dispatch_entries.status', 'IN_TRANSIT')
            ->whereNotIn('lorry_receipt_lr_links.lorry_invoice_id', $trackedLorryIds)
            ->distinct()->pluck('lorry_receipt_lr_links.lorry_invoice_id');
        $lorryIds = $trackedLorryIds->concat($untrackedIds)->unique()->values();
        $lorries = Invoice::query()->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)->whereIn('id', $lorryIds)->get()->keyBy('id');
        $links = LorryReceiptLrLink::query()->forCompany($companyId)
            ->whereIn('lorry_invoice_id', $lorryIds)->get()->groupBy('lorry_invoice_id');
        $lrs = Invoice::query()->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LR_RECEIPT)->with('items')
            ->whereIn('id', $links->flatten(1)->pluck('lr_invoice_id')->unique())->get()->keyBy('id');
        $positions = $assignments->isEmpty() ? collect() : collect($this->traccar->latestPositions())
            ->filter(fn (array $position): bool => isset($position['deviceId']))
            ->keyBy(fn (array $position): int => (int) $position['deviceId']);

        $trips = $assignments->map(function (LrTrackingAssignment $assignment) use ($lorries, $links, $lrs, $positions): ?array {
            $lorry = $lorries->get($assignment->lorry_invoice_id);
            if (! $lorry instanceof Invoice || ! $assignment->device instanceof LrTrackingDevice) {
                return null;
            }
            $position = $positions->get($assignment->device->traccar_device_id);

            return $this->presentTrip($lorry, $assignment, $links, $lrs, $position, $assignment->device);
        })->filter();
        $untracked = $untrackedIds->map(function ($lorryId) use ($lorries, $links, $lrs): ?array {
            $lorry = $lorries->get($lorryId);

            return $lorry instanceof Invoice ? $this->presentTrip($lorry, null, $links, $lrs) : null;
        })->filter();
        $trips = $trips->concat($untracked)->sortBy([
            fn (array $trip): int => $trip['status'] === 'UNTRACKED' ? 1 : 0,
            fn (array $trip): string => $trip['lorry_no'] ?? $trip['number'],
        ])->values();

        return [
            'trips' => $trips->all(),
            'summary' => $this->summary($trips),
            'capabilities' => ['manage' => $canManage],
            'refresh_seconds' => (int) config('services.traccar.refresh_seconds', 25),
            'server_time' => now()->toIso8601String(),
        ];
    }

    /** @return array{trip: array<string, mixed>|null, lr_id: int} */
    public function forLr(int $companyId, int $lrId, bool $canManage): array
    {
        $lr = Invoice::query()->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LR_RECEIPT)->findOrFail($lrId);
        if (LegacyLrCutoff::includes($lr)) {
            return ['trip' => null, 'lr_id' => $lr->id];
        }
        $lorryId = LorryReceiptLrLink::query()->forCompany($companyId)
            ->where('lr_invoice_id', $lr->id)->value('lorry_invoice_id');
        $trip = $lorryId === null ? null : collect($this->live($companyId, $canManage)['trips'])->firstWhere('id', (int) $lorryId);

        return ['trip' => $trip, 'lr_id' => $lr->id];
    }

    /**
     * Customer-safe latest positions for only the signed-in contact's active
     * shipments. Ownership and dispatch status are applied before Traccar is
     * queried; the company-wide control-tower payload is never exposed.
     *
     * @return array{shipments: list<array<string, mixed>>, refresh_seconds: int, server_time: string}
     */
    public function forCustomer(int $companyId, int $customerId): array
    {
        $hasTripLegs = JourneyLeg::query()->forCompany($companyId)->active()
            ->whereHas('lr', fn ($query) => $query->where('customer_id', $customerId)->whereDate('invoice_date', '>', LegacyLrCutoff::DATE))->exists();
        if ($hasTripLegs) {
            return $this->forCustomerTrips($companyId, $customerId);
        }

        $links = LorryReceiptLrLink::query()
            ->select('lorry_receipt_lr_links.*')
            ->forCompany($companyId)
            ->join('lr_dispatch_entries', 'lr_dispatch_entries.invoice_id', '=', 'lorry_receipt_lr_links.lr_invoice_id')
            ->join('invoices as customer_lrs', 'customer_lrs.id', '=', 'lorry_receipt_lr_links.lr_invoice_id')
            ->where('lr_dispatch_entries.company_id', $companyId)
            ->where('lr_dispatch_entries.status', 'IN_TRANSIT')
            ->where('customer_lrs.company_id', $companyId)
            ->where('customer_lrs.customer_id', $customerId)
            ->where('customer_lrs.type', Invoice::TYPE_LR_RECEIPT)
            ->whereDate('customer_lrs.invoice_date', '>', LegacyLrCutoff::DATE)
            ->get();
        $lorryIds = $links->pluck('lorry_invoice_id')->unique()->values();
        $lrs = Invoice::query()->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LR_RECEIPT)->where('customer_id', $customerId)
            ->with('items')->whereIn('id', $links->pluck('lr_invoice_id')->unique())->get()->keyBy('id');
        $lorries = Invoice::query()->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)->whereIn('id', $lorryIds)->get()->keyBy('id');
        $assignments = LrTrackingAssignment::query()->forCompany($companyId)->active()
            ->whereIn('lorry_invoice_id', $lorryIds)->with('device')->get()->keyBy('lorry_invoice_id');
        $positions = $assignments->isEmpty() ? collect() : collect($this->traccar->latestPositions())
            ->filter(fn (array $position): bool => isset($position['deviceId']))
            ->keyBy(fn (array $position): int => (int) $position['deviceId']);

        $shipments = $links->map(function ($link) use ($lrs, $lorries, $assignments, $positions): ?array {
            $lr = $lrs->get($link->lr_invoice_id);
            $lorry = $lorries->get($link->lorry_invoice_id);
            if (! $lr instanceof Invoice || ! $lorry instanceof Invoice) {
                return null;
            }

            /** @var LrTrackingAssignment|null $assignment */
            $assignment = $assignments->get($lorry->id);
            $device = $assignment?->device;
            $rawPosition = $device instanceof LrTrackingDevice ? $positions->get($device->traccar_device_id) : null;
            $position = is_array($rawPosition) ? $this->position($rawPosition) : null;
            $item = $lr->items->first();

            return [
                'lr_id' => $lr->id,
                'lr_number' => $lr->invoice_number,
                'route_from' => $item?->tr_from_name ?: $lr->tr_from_name,
                'route_to' => $item?->tr_to_name ?: $lr->tr_to_name,
                'vehicle_number' => $lorry->tr_lorry_no ?: ($lorry->tr_truck_no ?: $lr->tr_truck_no),
                'dispatch_status' => 'IN_TRANSIT',
                'tracking_status' => $assignment === null ? 'UNTRACKED' : $this->status($position),
                'position' => $position === null ? null : [
                    'latitude' => $position['latitude'],
                    'longitude' => $position['longitude'],
                    'fix_time' => $position['fix_time'],
                    'server_time' => $position['server_time'],
                    'accuracy' => $position['accuracy'],
                    'address' => $position['address'],
                ],
            ];
        })->filter()->sortByDesc('lr_id')->values();

        return [
            'shipments' => $shipments->all(),
            'refresh_seconds' => max(30, (int) config('services.traccar.refresh_seconds', 30)),
            'server_time' => now()->toIso8601String(),
        ];
    }

    /** @return array{data: list<array<string, mixed>>, meta: array<string, mixed>} */
    /** @return array{shipments: list<array<string, mixed>>, refresh_seconds: int, server_time: string} */
    private function forCustomerTrips(int $companyId, int $customerId): array
    {
        $legs = JourneyLeg::query()->forCompany($companyId)->active()->where('status', JourneyLeg::IN_TRANSIT)
            ->whereHas('lr', fn ($query) => $query->where('customer_id', $customerId)->whereDate('invoice_date', '>', LegacyLrCutoff::DATE))
            ->with(['lr.items', 'trip.selectedDevice', 'trip.trackingAssignments' => fn ($query) => $query->active()->with('device')])
            ->get();
        $assignments = $legs->pluck('trip.trackingAssignments')->flatten(1)->filter();
        $positions = $assignments->isEmpty() ? collect() : collect($this->traccar->latestPositions())
            ->filter(fn (array $position): bool => isset($position['deviceId']))
            ->keyBy(fn (array $position): int => (int) $position['deviceId']);

        $shipments = $legs->map(function (JourneyLeg $leg) use ($positions): array {
            $trip = $leg->trip;
            $assignment = $trip->trackingAssignments->first();
            $device = $assignment?->device;
            $raw = $device ? $positions->get($device->traccar_device_id) : null;
            $position = is_array($raw) ? $this->position($raw) : null;
            $item = $leg->lr->items->first();

            return [
                'lr_id' => $leg->lr_invoice_id,
                'lr_number' => $leg->lr->invoice_number,
                'route_from' => $item?->tr_from_name ?: $leg->lr->tr_from_name,
                'route_to' => $item?->tr_to_name ?: $leg->lr->tr_to_name,
                'vehicle_number' => $trip->vehicle_registration_number,
                'dispatch_status' => JourneyLeg::IN_TRANSIT,
                'tracking_status' => $assignment === null ? 'UNTRACKED' : $this->status($position),
                'position' => $position === null ? null : [
                    'latitude' => $position['latitude'],
                    'longitude' => $position['longitude'],
                    'fix_time' => $position['fix_time'],
                    'server_time' => $position['server_time'],
                    'accuracy' => $position['accuracy'],
                    'address' => $position['address'],
                ],
            ];
        })->values();

        return [
            'shipments' => $shipments->all(),
            'refresh_seconds' => max(30, (int) config('services.traccar.refresh_seconds', 30)),
            'server_time' => now()->toIso8601String(),
        ];
    }

    public function history(int $companyId, int $lorryId, ?string $fromInput, ?string $toInput): array
    {
        Invoice::query()->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)->findOrFail($lorryId);
        $latest = LrTrackingAssignment::query()->forCompany($companyId)
            ->where('lorry_invoice_id', $lorryId)->latest('started_at')->first();
        $to = $toInput ? Carbon::parse($toInput) : now();
        $to = $to->greaterThan(now()) ? now() : $to;
        $from = $fromInput ? Carbon::parse($fromInput) : ($latest?->started_at?->copy() ?? now()->subDay());
        if (! $fromInput && $from->lessThan(now()->subDay())) {
            $from = now()->subDay();
        }
        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages(['from' => 'The start time must be before the end time.']);
        }
        $maxDays = (int) config('services.traccar.history_max_days', 7);
        if (($to->getTimestamp() - $from->getTimestamp()) > $maxDays * 86400) {
            throw ValidationException::withMessages(['from' => "History is limited to {$maxDays} days per request."]);
        }

        $assignments = LrTrackingAssignment::query()->forCompany($companyId)
            ->where('lorry_invoice_id', $lorryId)->where('started_at', '<=', $to)
            ->where(fn ($query) => $query->whereNull('ended_at')->orWhere('ended_at', '>=', $from))
            ->with('device')->orderBy('started_at')->get();
        $limit = (int) config('services.traccar.history_limit', 10000);
        $positions = collect();

        foreach ($assignments as $assignment) {
            $segmentFrom = $assignment->started_at->greaterThan($from) ? $assignment->started_at : $from;
            $segmentTo = $assignment->ended_at !== null && $assignment->ended_at->lessThan($to) ? $assignment->ended_at : $to;
            foreach ($this->traccar->history($assignment->device->traccar_device_id, $segmentFrom, $segmentTo, $limit) as $position) {
                $normalized = $this->position($position);
                if ($normalized !== null) {
                    $positions->push($normalized);
                }
            }
        }

        $positions = $positions->unique('id')->sortBy('fix_time')->values();
        $truncated = $positions->count() >= $limit;

        return [
            'data' => $positions->take($limit)->values()->all(),
            'meta' => [
                'from' => $from->toIso8601String(),
                'to' => $to->toIso8601String(),
                'count' => min($positions->count(), $limit),
                'truncated' => $truncated,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function presentTrip(
        Invoice $lorry,
        ?LrTrackingAssignment $assignment,
        Collection $links,
        Collection $lrs,
        ?array $rawPosition = null,
        ?LrTrackingDevice $device = null,
    ): array {
        $lrRows = collect($links->get($lorry->id, []))->map(function ($link) use ($lrs): ?array {
            $lr = $lrs->get($link->lr_invoice_id);
            if (! $lr instanceof Invoice) {
                return null;
            }
            $item = $lr->items->first();

            return [
                'id' => $lr->id,
                'number' => $lr->invoice_number,
                'from' => $item?->tr_from_name,
                'to' => $item?->tr_to_name,
            ];
        })->filter()->values();
        $position = $rawPosition === null ? null : $this->position($rawPosition);

        return [
            'id' => $lorry->id,
            'number' => $lorry->invoice_number,
            'lorry_no' => $lorry->tr_lorry_no ?: $lorry->tr_truck_no,
            'driver' => $lorry->tr_driver_name ?: $device?->driver_name,
            'driver_phone' => $lorry->tr_driver_phone ?: $device?->driver_phone,
            'view_url' => "/admin/lorry-receipts/{$lorry->id}/view",
            'lrs' => $lrRows->all(),
            'status' => $assignment === null ? 'UNTRACKED' : $this->status($position),
            'position' => $position,
            'assignment' => $assignment === null ? null : [
                'id' => $assignment->id,
                'started_at' => $assignment->started_at->toIso8601String(),
                'device' => [
                    'id' => $device?->id,
                    'label' => $device?->label,
                ],
            ],
        ];
    }

    /** @return array<string, int> */
    /** @return array{trips: list<array<string, mixed>>, summary: array<string, int>, refresh_seconds: int, server_time: string} */
    public function liveTrips(int $companyId): array
    {
        $trips = Trip::query()->forCompany($companyId)->where('status', Trip::DISPATCHED)
            ->with(['selectedDevice', 'activeLegs.lr.items', 'trackingAssignments' => fn ($query) => $query->active()->with('device')])
            ->orderBy('trip_number')->get();
        $assignments = $trips->pluck('trackingAssignments')->flatten(1);
        $positions = $assignments->isEmpty() ? collect() : collect($this->traccar->latestPositions())
            ->filter(fn (array $position): bool => isset($position['deviceId']))
            ->keyBy(fn (array $position): int => (int) $position['deviceId']);

        $rows = $trips->map(function (Trip $trip) use ($positions): array {
            $assignment = $trip->trackingAssignments->first();
            $device = $assignment?->device;
            $position = $device ? $positions->get($device->traccar_device_id) : null;
            $position = is_array($position) ? $this->position($position) : null;

            return [
                'id' => $trip->id,
                'number' => $trip->trip_number,
                'vehicle_number' => $trip->vehicle_registration_number,
                'driver' => $trip->driver_name,
                'status' => $assignment === null ? 'UNTRACKED' : $this->status($position),
                'position' => $position,
                'assignment' => $assignment ? ['id' => $assignment->id, 'started_at' => $assignment->started_at, 'device' => ['id' => $device?->id, 'label' => $device?->label]] : null,
                'lrs' => $trip->activeLegs->map(fn ($leg): array => [
                    'id' => $leg->lr_invoice_id,
                    'number' => $leg->lr?->invoice_number,
                    'from' => $leg->lr?->items->first()?->tr_from_name,
                    'to' => $leg->lr?->items->first()?->tr_to_name,
                ])->values()->all(),
            ];
        })->values();

        return [
            'trips' => $rows->all(),
            'summary' => $this->summary($rows->map(fn (array $row): array => ['status' => $row['status']])),
            'refresh_seconds' => (int) config('services.traccar.refresh_seconds', 25),
            'server_time' => now()->toIso8601String(),
        ];
    }

    /** @return array{data: list<array<string, mixed>>, meta: array<string, mixed>} */
    public function tripHistory(Trip $trip, ?string $fromInput, ?string $toInput): array
    {
        $to = $toInput ? Carbon::parse($toInput) : now();
        $to = $to->greaterThan(now()) ? now() : $to;
        $latest = LrTrackingAssignment::query()->forCompany((int) $trip->company_id)
            ->where('trip_id', $trip->id)->latest('started_at')->first();
        $from = $fromInput ? Carbon::parse($fromInput) : ($latest?->started_at?->copy() ?? now()->subDay());
        if (! $fromInput && $from->lessThan(now()->subDay())) {
            $from = now()->subDay();
        }
        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages(['from' => 'The start time must be before the end time.']);
        }
        $maxDays = (int) config('services.traccar.history_max_days', 7);
        if (($to->getTimestamp() - $from->getTimestamp()) > $maxDays * 86400) {
            throw ValidationException::withMessages(['from' => "History is limited to {$maxDays} days per request."]);
        }

        $assignments = LrTrackingAssignment::query()->forCompany((int) $trip->company_id)
            ->where('trip_id', $trip->id)->where('started_at', '<=', $to)
            ->where(fn ($query) => $query->whereNull('ended_at')->orWhere('ended_at', '>=', $from))
            ->with('device')->orderBy('started_at')->get();
        $limit = (int) config('services.traccar.history_limit', 10000);
        $positions = collect();
        foreach ($assignments as $assignment) {
            $segmentFrom = $assignment->started_at->greaterThan($from) ? $assignment->started_at : $from;
            $segmentTo = $assignment->ended_at !== null && $assignment->ended_at->lessThan($to) ? $assignment->ended_at : $to;
            foreach ($this->traccar->history($assignment->device->traccar_device_id, $segmentFrom, $segmentTo, $limit) as $raw) {
                $position = $this->position($raw);
                if ($position !== null) {
                    $positions->push($position);
                }
            }
        }
        $positions = $positions->unique('id')->sortBy('fix_time')->values();

        return ['data' => $positions->take($limit)->values()->all(), 'meta' => [
            'from' => $from->toIso8601String(),
            'to' => $to->toIso8601String(),
            'count' => min($positions->count(), $limit),
            'truncated' => $positions->count() >= $limit,
        ]];
    }

    private function summary(Collection $trips): array
    {
        $summary = ['active' => 0, 'live' => 0, 'delayed' => 0, 'stale' => 0, 'offline' => 0, 'waiting' => 0, 'untracked' => 0];
        foreach ($trips as $trip) {
            $key = strtolower($trip['status']);
            if (array_key_exists($key, $summary)) {
                $summary[$key]++;
            }
            if ($trip['status'] !== 'UNTRACKED') {
                $summary['active']++;
            }
        }

        return $summary;
    }

    /**
     * Resolve Traccar statuses for paginated Trips that have tracking registered
     * (either an active tracking assignment or a registered device on an open Trip).
     *
     * @param  iterable<int, Trip>  $trips
     * @return array<int, string>
     */
    public function trackingStatusesForTrips(iterable $trips): array
    {
        $tripList = collect($trips);
        $hasActiveAssignment = $tripList->contains(function (Trip $trip): bool {
            $assignment = $trip->relationLoaded('trackingAssignments')
                ? $trip->trackingAssignments->first()
                : null;

            return $assignment !== null && $assignment->device !== null;
        });

        $positions = collect();
        if ($hasActiveAssignment) {
            try {
                $positions = collect($this->traccar->latestPositions())
                    ->filter(fn (array $position): bool => isset($position['deviceId']))
                    ->keyBy(fn (array $position): int => (int) $position['deviceId']);
            } catch (TraccarException $exception) {
                report($exception);
            }
        }

        $statuses = [];
        foreach ($tripList as $trip) {
            $assignment = $trip->relationLoaded('trackingAssignments')
                ? $trip->trackingAssignments->first()
                : null;
            $assignmentDevice = $assignment?->device;

            if ($assignmentDevice !== null) {
                $rawPosition = $positions->get((int) $assignmentDevice->traccar_device_id);
                $position = is_array($rawPosition) ? $this->position($rawPosition) : null;
                $statuses[(int) $trip->id] = $this->status($position);
                continue;
            }

            if (in_array($trip->status, [Trip::PLANNED, Trip::DISPATCHED], true) && $trip->selected_device_id !== null) {
                $statuses[(int) $trip->id] = 'WAITING';
            }
        }

        return $statuses;
    }

    /** @return array<string, mixed> */
    public function tripTracking(Trip $trip): array
    {
        $trip->load([
            'selectedDevice',
            'activeLegs.lr.items',
            'legs.lr.items',
            'trackingAssignments' => fn ($query) => $query->active()->with('device'),
        ]);
        $assignment = $trip->trackingAssignments->first();
        $device = $assignment?->device ?? $trip->selectedDevice;
        $legs = $trip->activeLegs->isNotEmpty() ? $trip->activeLegs : $trip->legs;
        $firstLeg = $legs->sortBy('id')->first();
        $lastLeg = $legs->sortBy('id')->last();
        $from = $firstLeg?->from_name ?: ($firstLeg?->lr?->tr_from_name ?: $firstLeg?->lr?->items->first()?->tr_from_name) ?: $trip->origin_name;
        $to = $lastLeg?->to_name ?: ($lastLeg?->lr?->tr_to_name ?: $lastLeg?->lr?->items->first()?->tr_to_name);

        $rawPosition = null;
        $traccarUnavailable = false;
        if ($device !== null) {
            try {
                $rawPosition = collect($this->traccar->latestPositions())
                    ->first(fn (array $item): bool => isset($item['deviceId']) && (int) $item['deviceId'] === (int) $device->traccar_device_id);
            } catch (TraccarException $exception) {
                report($exception);
                $traccarUnavailable = true;
            }
        }

        $position = is_array($rawPosition) ? $this->position($rawPosition) : null;
        $status = $assignment === null ? ($device === null ? 'UNTRACKED' : 'WAITING') : $this->status($position);

        return [
            'trip_id' => $trip->id,
            'trip_number' => $trip->trip_number,
            'trip_status' => $trip->status,
            'from' => $from,
            'to' => $to,
            'vehicle_number' => $trip->vehicle_registration_number,
            'driver_name' => $trip->driver_name ?: $device?->driver_name,
            'driver_phone' => $trip->driver_phone ?: $device?->driver_phone,
            'status' => $status,
            'traccar_unavailable' => $traccarUnavailable,
            'device' => $device === null ? null : [
                'id' => $device->id,
                'label' => $device->label,
                'driver_name' => $device->driver_name,
                'driver_phone' => $device->driver_phone,
                'last_position_at' => $device->last_position_at?->toIso8601String(),
            ],
            'position' => $position === null ? null : array_merge($position, [
                'city' => $this->cityFromAddress($position['address']),
                'maps_url' => "https://www.google.com/maps?q={$position['latitude']},{$position['longitude']}",
            ]),
        ];
    }

    /** @return array<string, mixed>|null */
    private function position(array $raw): ?array
    {
        if (! isset($raw['latitude'], $raw['longitude'], $raw['fixTime']) || ! is_numeric($raw['latitude']) || ! is_numeric($raw['longitude'])) {
            return null;
        }
        $fixTime = Carbon::parse($raw['fixTime']);
        $serverTime = isset($raw['serverTime']) ? Carbon::parse($raw['serverTime']) : $fixTime;

        $address = isset($raw['address']) && is_string($raw['address']) && trim($raw['address']) !== ''
            ? mb_substr(trim($raw['address']), 0, 500)
            : null;

        return [
            'id' => (int) ($raw['id'] ?? crc32($fixTime->toIso8601String().$raw['latitude'].$raw['longitude'])),
            'latitude' => (float) $raw['latitude'],
            'longitude' => (float) $raw['longitude'],
            'fix_time' => $fixTime->toIso8601String(),
            'server_time' => $serverTime->toIso8601String(),
            'valid' => (bool) ($raw['valid'] ?? true),
            'speed_kmh' => isset($raw['speed']) && is_numeric($raw['speed']) ? round((float) $raw['speed'] * 1.852, 1) : null,
            'course' => isset($raw['course']) && is_numeric($raw['course']) ? (float) $raw['course'] : null,
            'accuracy' => isset($raw['accuracy']) && is_numeric($raw['accuracy']) ? (float) $raw['accuracy'] : null,
            'address' => $address,
            'city' => $this->cityFromAddress($address),
        ];
    }

    private function cityFromAddress(?string $address): ?string
    {
        if ($address === null || trim($address) === '') {
            return null;
        }
        $parts = array_values(array_filter(array_map('trim', explode(',', $address)), fn (string $part): bool => $part !== ''));
        $count = count($parts);
        if ($count >= 3) {
            return $parts[$count - 3];
        }

        return $parts[0] ?? null;
    }

    private function status(?array $position): string
    {
        if ($position === null) {
            return 'WAITING';
        }
        if (! $position['valid']) {
            return 'STALE';
        }
        $receivedAge = max(0, now()->getTimestamp() - Carbon::parse($position['server_time'])->getTimestamp());
        if ($receivedAge > (int) config('services.traccar.offline_seconds', 900)) {
            return 'OFFLINE';
        }
        if ($receivedAge > (int) config('services.traccar.stale_seconds', 300)) {
            return 'STALE';
        }
        $delay = max(0, Carbon::parse($position['server_time'])->getTimestamp() - Carbon::parse($position['fix_time'])->getTimestamp());
        if ($delay > (int) config('services.traccar.delayed_seconds', 300)) {
            return 'DELAYED';
        }

        return 'LIVE';
    }
}
