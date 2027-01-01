<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Modules\LrReceipts\Models\JourneyLeg;
use Modules\LrReceipts\Models\Trip;
use Modules\LrReceipts\Models\TripStop;

class TripManifestService
{
    public function __construct(
        private readonly TripStopPlanner $planner,
        private readonly JourneyLegService $legs,
    ) {}

    public function sync(Trip $trip, array $data, ?int $actorId): void
    {
        $selectedIds = collect($data['lr_ids'] ?? [])->map(fn ($id): int => (int) $id)->unique()->values();
        $lrs = $this->selectedLrs($trip, $selectedIds);
        $existingDetails = JourneyLeg::query()->where('trip_id', $trip->id)->active()->get()
            ->mapWithKeys(fn (JourneyLeg $leg): array => [$leg->lr_invoice_id => $leg->only([
                'from_name', 'to_name', 'no_of_packages', 'actual_weight', 'charged_weight',
            ])]);

        if (! $trip->wasRecentlyCreated) {
            $existing = JourneyLeg::query()->where('trip_id', $trip->id)->active()->with('trip')->get();
            foreach ($existing as $leg) {
                $this->legs->removePlanning($leg, $actorId);
            }
            $trip->stops()->delete();
        }

        $details = collect($data['trip_details'] ?? [])->keyBy(fn (array $detail): int => (int) $detail['lr_id']);
        $hasTripDetails = array_key_exists('trip_details', $data);
        $stopInputs = collect($data['stops'] ?? [])->filter(fn ($stop): bool => ! empty($stop['lr_ids']));
        if ($hasTripDetails) {
            $stopInputs = $this->stopsFromTripDetails($selectedIds, $lrs, $details);
        } elseif ($stopInputs->isEmpty() && $lrs->isNotEmpty()) {
            $stopInputs = collect($this->planner->suggestions($lrs->values()));
        }

        $assigned = [];
        foreach ($stopInputs->values() as $index => $input) {
            $stop = $trip->stops()->create([
                'company_id' => $trip->company_id,
                'sequence' => $index + 1,
                'stop_type' => $input['stop_type'] ?? 'DELIVERY',
                'destination_name' => trim((string) $input['destination_name']),
                'address' => $input['address'] ?? null,
                'contact_name' => $input['contact_name'] ?? null,
                'contact_phone' => $input['contact_phone'] ?? null,
                'planned_arrival_at' => $input['planned_arrival_at'] ?? null,
                'status' => 'PENDING',
            ]);

            foreach (array_unique($input['lr_ids']) as $lrId) {
                $lrId = (int) $lrId;
                if (! $selectedIds->contains($lrId) || isset($assigned[$lrId])) {
                    throw ValidationException::withMessages(['stops' => 'Every LR must be assigned to exactly one selected stop.']);
                }
                $detail = $hasTripDetails ? $details->get($lrId) : $existingDetails->get($lrId);
                $this->legs->assign($trip, $lrs->get($lrId), $stop, $actorId, $detail);
                $assigned[$lrId] = true;
            }
        }

        if (count($assigned) !== $selectedIds->count()) {
            throw ValidationException::withMessages(['stops' => 'Every selected LR needs one destination stop.']);
        }
    }

    public function add(Trip $trip, array $data, ?int $actorId): array
    {
        $selectedIds = collect($data['lr_ids'] ?? [])->map(fn ($id): int => (int) $id)->unique()->values();
        $lrs = $this->selectedLrs($trip, $selectedIds);
        $details = collect($data['trip_details'] ?? [])->keyBy(fn (array $detail): int => (int) $detail['lr_id']);
        $added = [];

        foreach ($selectedIds as $lrId) {
            if ($trip->activeLegs()->where('lr_invoice_id', $lrId)->exists()) {
                throw ValidationException::withMessages(['lr_ids' => 'An LR is already on this Trip.']);
            }
            $lr = $lrs->get($lrId);
            $detail = $details->get($lrId);
            if (! $detail) {
                throw ValidationException::withMessages(['trip_details' => 'Enter Trip Details for every selected LR.']);
            }
            $destination = trim((string) ($detail['to_name'] ?? ''));
            if ($destination === '') {
                throw ValidationException::withMessages(['trip_details' => "Enter To Station for LR {$lr->invoice_number}."]);
            }
            $stop = $this->openDeliveryStop($trip, $destination, $lr->consigneeCustomer?->name);
            $added[] = $this->legs->assign($trip, $lr, $stop, $actorId, $detail);
        }

        return $added;
    }

    private function stopsFromTripDetails(Collection $selectedIds, Collection $lrs, Collection $details): Collection
    {
        return $selectedIds->map(function (int $lrId) use ($lrs, $details): array {
            $lr = $lrs->get($lrId);
            $detail = $details->get($lrId);
            if (! $detail || trim((string) ($detail['to_name'] ?? '')) === '') {
                throw ValidationException::withMessages(['trip_details' => "Enter To Station for LR {$lr->invoice_number}."]);
            }

            return [
                'stop_type' => 'DELIVERY',
                'destination_name' => trim((string) $detail['to_name']),
                'contact_name' => $lr->consigneeCustomer?->name,
                'lr_ids' => [$lrId],
            ];
        })->groupBy(fn (array $stop): string => mb_strtolower($stop['destination_name']).'|'.mb_strtolower((string) $stop['contact_name']))
            ->map(fn (Collection $stops): array => array_merge($stops->first(), [
                'lr_ids' => $stops->flatMap(fn (array $stop): array => $stop['lr_ids'])->values()->all(),
            ]))->values();
    }

    private function openDeliveryStop(Trip $trip, string $destination, ?string $consignee): TripStop
    {
        $stop = $trip->stops()->where('stop_type', 'DELIVERY')->where('status', '!=', 'COMPLETED')->get()
            ->first(fn ($candidate): bool => mb_strtolower(trim($candidate->destination_name)) === mb_strtolower($destination)
                && mb_strtolower(trim((string) $candidate->contact_name)) === mb_strtolower(trim((string) $consignee)));

        return $stop ?: $trip->stops()->create([
            'company_id' => $trip->company_id,
            'sequence' => ((int) $trip->stops()->max('sequence')) + 1,
            'stop_type' => 'DELIVERY',
            'destination_name' => $destination,
            'contact_name' => $consignee,
            'status' => 'PENDING',
        ]);
    }

    private function selectedLrs(Trip $trip, Collection $selectedIds): Collection
    {
        $lrs = Invoice::query()->where('company_id', $trip->company_id)
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->with(['items', 'customer', 'consigneeCustomer'])->whereIn('id', $selectedIds)->get()->keyBy('id');
        if ($lrs->count() !== $selectedIds->count()) {
            throw ValidationException::withMessages(['lr_ids' => 'One or more selected LRs are unavailable.']);
        }

        return $lrs;
    }

    public function lrsForTrip(Trip $trip): Collection
    {
        return Invoice::query()->where('company_id', $trip->company_id)
            ->whereIn('id', $trip->legs()->pluck('lr_invoice_id'))->get();
    }
}
