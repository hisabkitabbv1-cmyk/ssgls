<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Support\Facades\DB;
use Modules\LrReceipts\Models\DeliveryEvent;
use Modules\LrReceipts\Models\JourneyLeg;
use Modules\LrReceipts\Models\LorryPartyProfile;
use Modules\LrReceipts\Models\LorryReceiptLrLink;
use Modules\LrReceipts\Models\LrDispatchEntry;
use Modules\LrReceipts\Models\LrPodReview;
use Modules\LrReceipts\Models\LrTrackingAssignment;
use Modules\LrReceipts\Models\Trip;
use Modules\LrReceipts\Models\TripStop;
use Modules\LrReceipts\Models\Vehicle;

class TripBackfillService
{
    public function __construct(
        private readonly JourneyLegService $legs,
        private readonly TrackingAssignmentService $tracking,
    ) {}

    public function backfillCompany(int $companyId): array
    {
        $ids = LorryReceiptLrLink::query()->forCompany($companyId)->pluck('lorry_invoice_id')
            ->merge(LrTrackingAssignment::query()->forCompany($companyId)->whereNotNull('lorry_invoice_id')->pluck('lorry_invoice_id'))->unique()->values();
        $totals = $this->emptyTotals();
        Invoice::query()->where('company_id', $companyId)->where('type', Invoice::TYPE_LORRY_RECEIPT)
            ->whereIn('id', $ids)->with('items')->chunkById(100, function ($lorries) use (&$totals): void {
                foreach ($lorries as $lorry) {
                    $result = $this->backfillLorry($lorry);
                    foreach ($totals as $key => $value) {
                        $totals[$key] = $value + $result[$key];
                    }
                }
            });

        $totals = $this->sumTotals($totals, $this->repairLegacyCutoff($companyId));

        return $totals;
    }

    private function backfillLorry(Invoice $lorry): array
    {
        return DB::transaction(function () use ($lorry): array {
            $existing = Trip::query()->where('lorry_invoice_id', $lorry->id)->first();
            if ($existing !== null) {
                return $this->sumTotals(
                    $this->repairLegacyNumber($existing, $lorry),
                    $this->repairFullyPaidLegacy($existing, $lorry),
                );
            }
            $companyId = (int) $lorry->company_id;
            $links = LorryReceiptLrLink::query()->forCompany($companyId)->where('lorry_invoice_id', $lorry->id)->get();
            $lrs = Invoice::query()->where('company_id', $companyId)->whereIn('id', $links->pluck('lr_invoice_id'))
                ->with(['items', 'customer', 'consigneeCustomer'])->get()->keyBy('id');
            $states = LrDispatchEntry::query()->where('company_id', $companyId)->whereIn('invoice_id', $lrs->keys())->pluck('status', 'invoice_id');
            $vehicle = $this->vehicle($lorry);
            $driver = $this->driver($lorry);
            $final = fn (string $number): bool => in_array($states[$number] ?? 'IN_TRANSIT', ['DELIVERED', 'SETTLED', 'UNDELIVERED', 'RETURNED', 'CANCELLED'], true);
            $completed = $lrs->isNotEmpty() && $lrs->keys()->every(fn ($id): bool => $final((string) $id));
            $tripNumber = $this->challanTripNumber($lorry);
            $trip = Trip::query()->create([
                'company_id' => $companyId, 'trip_number' => $tripNumber ?? $this->fallbackTripNumber($lorry),
                'status' => $completed ? Trip::COMPLETED : Trip::DISPATCHED,
                'vehicle_id' => $vehicle?->id, 'driver_profile_id' => $driver?->id, 'lorry_invoice_id' => $lorry->id,
                'vehicle_registration_number' => mb_strtoupper(trim((string) $lorry->tr_lorry_no)) ?: null,
                'driver_name' => $lorry->tr_driver_name, 'driver_phone' => $lorry->tr_driver_phone,
                'driver_licence_no' => $lorry->tr_driver_licence_no,
                'origin_name' => $lrs->first()?->items->first()?->tr_from_name ?: $lorry->tr_from_name ?: 'Legacy origin',
                'planned_dispatch_at' => $lorry->invoice_date, 'dispatched_at' => $lorry->invoice_date,
                'completed_at' => $completed ? $lorry->updated_at : null, 'migration_source' => 'legacy_lorry_receipt',
                'created_at' => $lorry->created_at, 'updated_at' => now(),
            ]);

            $legCount = 0;
            $groups = $lrs->groupBy(fn (Invoice $lr): string => mb_strtolower((string) $lr->items->first()?->tr_to_name).'|'.($lr->consignee_customer_id ?? 0));
            foreach ($groups->values() as $index => $rows) {
                $isComplete = $rows->keys()->every(fn ($id): bool => $final((string) $id));
                $stop = $trip->stops()->create([
                    'company_id' => $companyId, 'sequence' => $index + 1, 'stop_type' => TripStop::DELIVERY,
                    'destination_name' => $rows->first()->items->first()?->tr_to_name ?: 'Legacy destination',
                    'contact_name' => $rows->first()->consigneeCustomer?->name, 'contact_phone' => $rows->first()->consigneeCustomer?->phone,
                    'status' => $isComplete ? TripStop::COMPLETED : TripStop::PENDING, 'completed_at' => $isComplete ? $lorry->updated_at : null,
                ]);
                foreach ($rows as $lr) {
                    $this->backfillLeg($trip, $stop, $lr, $states[$lr->id] ?? 'IN_TRANSIT');
                    $legCount++;
                }
            }
            $tracking = $this->migrateTracking($lorry, $trip);
            $repairs = $this->repairFullyPaidLegacy($trip, $lorry);

            return $this->sumTotals([
                'trips' => 1,
                'legs' => $legCount,
                'vehicles' => $vehicle?->wasRecentlyCreated ? 1 : 0,
                'tracking' => $tracking,
                'number_conflicts' => $tripNumber === null ? 1 : 0,
            ], $repairs);
        });
    }

    /** @return array<string, int> */
    private function emptyTotals(): array
    {
        return [
            'trips' => 0,
            'legs' => 0,
            'vehicles' => 0,
            'tracking' => 0,
            'renumbered' => 0,
            'number_conflicts' => 0,
            'delivered' => 0,
            'pod_exempt' => 0,
            'pod_approved' => 0,
            'tracking_stopped' => 0,
            'stops_completed' => 0,
            'trips_completed' => 0,
        ];
    }

    private function sumTotals(array ...$rows): array
    {
        $totals = $this->emptyTotals();
        foreach ($rows as $row) {
            foreach ($totals as $key => $value) {
                $totals[$key] = $value + (int) ($row[$key] ?? 0);
            }
        }

        return $totals;
    }

    /**
     * Infer delivery only for fully paid historical LRs during an explicit backfill.
     * Customer payments never trigger operational delivery in the live workflow.
     */
    private function repairFullyPaidLegacy(Trip $trip, Invoice $lorry): array
    {
        $totals = $this->emptyTotals();
        $occurredAt = $lorry->updated_at ?? $trip->dispatched_at ?? $trip->created_at;
        $legs = $trip->legs()->where('migration_source', 'legacy_lorry_link')
            ->with(['lr', 'destinationStop', 'deliveryEvents'])->lockForUpdate()->get();
        $paidLrIds = InvoiceItem::query()->where('company_id', $trip->company_id)
            ->whereIn('source_lr_invoice_id', $legs->pluck('lr_invoice_id'))
            ->whereHas('invoice', fn ($query) => $query->where('type', Invoice::TYPE_INVOICE_RECEIPT)->where('due_amount', 0))
            ->pluck('source_lr_invoice_id')->unique();

        foreach ($legs as $leg) {
            $lr = $leg->lr;
            if ($lr === null || ! LegacyLrCutoff::includes($lr) || ! $paidLrIds->contains($lr->id)) {
                continue;
            }
            $totals = $this->sumTotals($totals, $this->repairLegacyPod($lr, true, $occurredAt));
            if (! $leg->active) {
                continue;
            }

            if (! $leg->deliveryEvents->contains('outcome', DeliveryEvent::DELIVERED)) {
                DeliveryEvent::query()->create([
                    'company_id' => $trip->company_id,
                    'lr_invoice_id' => $lr->id,
                    'journey_leg_id' => $leg->id,
                    'trip_stop_id' => $leg->destination_stop_id,
                    'outcome' => DeliveryEvent::DELIVERED,
                    'occurred_at' => $occurredAt,
                    'actor_id' => null,
                    'notes' => 'Inferred from a fully paid legacy Invoice Receipt; not a newly observed delivery event.',
                    'migration_source' => 'legacy_fully_paid_receipt',
                ]);
            }
            $leg->forceFill([
                'status' => JourneyLeg::DELIVERED,
                'active' => false,
                'ended_at' => $occurredAt,
                'ended_by' => null,
            ])->save();
            $this->legs->projectStatus(
                (int) $trip->company_id,
                (int) $lr->id,
                JourneyLeg::DELIVERED,
                null,
                'migration.legacy_fully_paid',
            );
            $totals['delivered']++;
        }

        foreach ($trip->stops()->get() as $stop) {
            if ($stop->status !== TripStop::COMPLETED && $stop->legs()->exists() && ! $stop->legs()->active()->exists()) {
                $stop->forceFill(['status' => TripStop::COMPLETED, 'completed_at' => $occurredAt])->save();
                $totals['stops_completed']++;
            }
        }
        if ($trip->status === Trip::DISPATCHED && $trip->legs()->exists() && ! $trip->activeLegs()->exists()) {
            $trip->forceFill([
                'status' => Trip::COMPLETED,
                'completed_at' => $occurredAt,
                'completed_by' => null,
            ])->save();
            $this->tracking->stopTrip((int) $trip->company_id, (int) $trip->id, null);
            $totals['trips_completed']++;
        }

        return $totals;
    }

    private function repairLegacyCutoff(int $companyId): array
    {
        $totals = $this->emptyTotals();
        Invoice::query()->where('company_id', $companyId)->where('type', Invoice::TYPE_LR_RECEIPT)
            ->whereDate('invoice_date', '<=', LegacyLrCutoff::DATE)->chunkById(100, function ($lrs) use ($companyId, &$totals): void {
                $paidLrIds = InvoiceItem::query()->where('company_id', $companyId)
                    ->whereIn('source_lr_invoice_id', $lrs->pluck('id'))
                    ->whereHas('invoice', fn ($query) => $query->where('type', Invoice::TYPE_INVOICE_RECEIPT)->where('due_amount', 0))
                    ->pluck('source_lr_invoice_id')->unique();

                foreach ($lrs as $lr) {
                    $paid = $paidLrIds->contains($lr->id);
                    $result = DB::transaction(function () use ($companyId, $lr, $paid): array {
                        $totals = $this->repairLegacyPod($lr, $paid, $lr->updated_at ?? $lr->created_at ?? now());
                        $hasActiveLeg = JourneyLeg::query()->forCompany($companyId)->where('lr_invoice_id', $lr->id)->active()->exists();
                        $status = LrDispatchEntry::query()->where('company_id', $companyId)->where('invoice_id', $lr->id)->value('status');
                        if ($paid && ! $hasActiveLeg && $status !== JourneyLeg::DELIVERED) {
                            $this->legs->projectStatus($companyId, (int) $lr->id, JourneyLeg::DELIVERED, null, 'migration.legacy_fully_paid_cutoff');
                            $totals['delivered']++;
                        }

                        return $totals;
                    });
                    $totals = $this->sumTotals($totals, $result);
                }
            });

        Trip::query()->forCompany($companyId)
            ->whereHas('legs.lr', fn ($query) => $query->whereDate('invoice_date', '<=', LegacyLrCutoff::DATE))
            ->whereDoesntHave('legs.lr', function ($query): void {
                $query->whereNull('invoice_date')->orWhereDate('invoice_date', '>', LegacyLrCutoff::DATE);
            })
            ->whereHas('trackingAssignments', fn ($query) => $query->active())
            ->chunkById(100, function ($trips) use ($companyId, &$totals): void {
                foreach ($trips as $trip) {
                    if ($this->tracking->stopTrip($companyId, (int) $trip->id, null) !== null) {
                        $totals['tracking_stopped']++;
                    }
                }
            });

        return $totals;
    }

    private function repairLegacyPod(Invoice $lr, bool $paid, mixed $occurredAt): array
    {
        $totals = $this->emptyTotals();
        if ($lr->tr_pod_required) {
            Invoice::query()->where('company_id', $lr->company_id)->whereKey($lr->id)->update(['tr_pod_required' => false]);
            $lr->setAttribute('tr_pod_required', false);
            $totals['pod_exempt']++;
        }
        if (! $paid) {
            return $totals;
        }

        $latestStatus = LrPodReview::query()->where('company_id', $lr->company_id)
            ->where('invoice_id', $lr->id)->latest('id')->value('status');
        if ($latestStatus !== LrPodReview::STATUS_APPROVED) {
            LrPodReview::query()->create([
                'company_id' => $lr->company_id,
                'invoice_id' => $lr->id,
                'media_id' => null,
                'status' => LrPodReview::STATUS_APPROVED,
                'source' => LrPodReview::SOURCE_LEGACY,
                'uploaded_by' => null,
                'reviewed_by' => null,
                'reviewed_at' => $occurredAt,
                'rejection_reason' => null,
            ]);
            $totals['pod_approved']++;
        }

        return $totals;
    }

    private function repairLegacyNumber(Trip $trip, Invoice $lorry): array
    {
        if ($trip->migration_source !== 'legacy_lorry_receipt' || ! str_starts_with((string) $trip->trip_number, 'LEGACY-')) {
            return $this->emptyTotals();
        }

        $number = $this->challanTripNumber($lorry, $trip);
        if ($number === null) {
            return array_merge($this->emptyTotals(), ['number_conflicts' => 1]);
        }
        if ($number === $trip->trip_number) {
            return $this->emptyTotals();
        }

        $trip->forceFill(['trip_number' => $number])->save();

        return array_merge($this->emptyTotals(), ['renumbered' => 1]);
    }

    private function challanTripNumber(Invoice $lorry, ?Trip $trip = null): ?string
    {
        $number = trim((string) $lorry->invoice_number);
        if ($number === '' || mb_strlen($number) > 40) {
            return null;
        }

        $conflict = Trip::query()->where('trip_number', $number);
        if ($trip !== null) {
            $conflict->whereKeyNot($trip->id);
        }

        return $conflict->exists() ? null : $number;
    }

    private function fallbackTripNumber(Invoice $lorry): string
    {
        return 'LEGACY-'.str_pad((string) $lorry->id, 6, '0', STR_PAD_LEFT);
    }

    private function migrateTracking(Invoice $lorry, Trip $trip): int
    {
        $count = 0;
        $hasActive = false;
        $assignments = LrTrackingAssignment::query()->forCompany((int) $lorry->company_id)
            ->where('lorry_invoice_id', $lorry->id)->orderBy('started_at')->orderBy('id')->get();
        foreach ($assignments as $assignment) {
            if ($assignment->ended_at === null) {
                $busy = LrTrackingAssignment::query()->active()->where('device_id', $assignment->device_id)
                    ->whereNotNull('trip_id')->whereKeyNot($assignment->id)->exists();
                if ($hasActive || $busy) {
                    continue;
                }
                $hasActive = true;
            }
            $assignment->forceFill(['trip_id' => $trip->id])->save();
            $count++;
        }

        return $count;
    }

    private function backfillLeg(Trip $trip, TripStop $stop, Invoice $lr, string $state): void
    {
        $state = $state === 'SETTLED' ? 'DELIVERED' : $state;
        $closed = in_array($state, ['DELIVERED', 'UNDELIVERED', 'RETURNED', 'CANCELLED'], true);
        $leg = JourneyLeg::query()->create([
            'company_id' => $trip->company_id, 'lr_invoice_id' => $lr->id, 'trip_id' => $trip->id,
            'destination_stop_id' => $stop->id, 'leg_sequence' => 1, 'status' => $state,
            'active' => ! $closed, 'assigned_at' => $trip->dispatched_at, 'dispatched_at' => $trip->dispatched_at,
            'ended_at' => $closed ? $trip->lorryReceipt->updated_at : null, 'migration_source' => 'legacy_lorry_link',
        ]);
        if ($closed) {
            DeliveryEvent::query()->create([
                'company_id' => $trip->company_id, 'lr_invoice_id' => $lr->id, 'journey_leg_id' => $leg->id,
                'trip_stop_id' => $stop->id, 'outcome' => $state, 'occurred_at' => $trip->lorryReceipt->updated_at,
                'reason' => $state === 'DELIVERED' ? null : 'Legacy operational outcome',
                'notes' => 'Inferred during migration; not a newly observed delivery event.', 'migration_source' => 'legacy_dispatch_state',
            ]);
        }
        $this->legs->projectStatus((int) $trip->company_id, (int) $lr->id, $state, null, 'migration.backfill');
    }

    private function vehicle(Invoice $lorry): ?Vehicle
    {
        $registration = mb_strtoupper(trim((string) $lorry->tr_lorry_no));
        if ($registration === '' || in_array($registration, ['UNKNOWN', 'N/A', '-'], true)) {
            return null;
        }

        return Vehicle::query()->firstOrCreate(['company_id' => $lorry->company_id, 'registration_number' => $registration], [
            'vehicle_type' => $lorry->tr_vehicle_type, 'owner_profile_id' => $lorry->tr_owner_profile_id, 'status' => Vehicle::STATUS_ACTIVE,
        ]);
    }

    private function driver(Invoice $lorry): ?LorryPartyProfile
    {
        if ($lorry->tr_driver_profile_id) {
            return LorryPartyProfile::query()->forCompany((int) $lorry->company_id)->find($lorry->tr_driver_profile_id);
        }
        $name = trim((string) $lorry->tr_driver_name);
        if ($name === '') {
            return null;
        }
        $matches = LorryPartyProfile::query()->forCompany((int) $lorry->company_id)->where('type', 'DRIVER')->where('name', $name)->limit(2)->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }
}
