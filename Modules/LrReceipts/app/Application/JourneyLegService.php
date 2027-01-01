<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Validation\ValidationException;
use Modules\LrReceipts\Models\JourneyLeg;
use Modules\LrReceipts\Models\LrDispatchEntry;
use Modules\LrReceipts\Models\LrDispatchEvent;
use Modules\LrReceipts\Models\Trip;
use Modules\LrReceipts\Models\TripStop;

class JourneyLegService
{
    public function __construct(private readonly TripStopPlanner $planner) {}

    public function assign(Trip $trip, Invoice $lr, TripStop $stop, ?int $actorId, ?array $details = null): JourneyLeg
    {
        $lr = Invoice::query()->where('company_id', $trip->company_id)
            ->where('type', Invoice::TYPE_LR_RECEIPT)->whereKey($lr->id)->lockForUpdate()->firstOrFail();

        $active = JourneyLeg::query()->forCompany($trip->company_id)->where('lr_invoice_id', $lr->id)
            ->active()->lockForUpdate()->first();
        if ($active !== null) {
            if ((int) $active->trip_id === (int) $trip->id && (int) $active->destination_stop_id === (int) $stop->id) {
                return $active;
            }

            throw ValidationException::withMessages(['lr_ids' => "LR {$lr->invoice_number} already has an active Trip assignment."]);
        }

        $previous = JourneyLeg::query()->where('lr_invoice_id', $lr->id)->latest('leg_sequence')->first();
        $operationalStatus = LrDispatchEntry::query()->where('company_id', $trip->company_id)
            ->where('invoice_id', $lr->id)->value('status');
        if ($operationalStatus && ! in_array($operationalStatus, ['BOOKED', JourneyLeg::IN_TRANSIT, JourneyLeg::AWAITING_TRANSFER], true)) {
            throw ValidationException::withMessages(['lr_ids' => "LR {$lr->invoice_number} is not eligible for a new Trip assignment."]);
        }
        $status = $trip->status === Trip::DISPATCHED ? JourneyLeg::IN_TRANSIT : JourneyLeg::ASSIGNED;
        $leg = JourneyLeg::query()->create(array_merge([
            'company_id' => $trip->company_id,
            'lr_invoice_id' => $lr->id,
            'trip_id' => $trip->id,
            'destination_stop_id' => $stop->id,
            'leg_sequence' => ((int) JourneyLeg::query()->where('lr_invoice_id', $lr->id)->max('leg_sequence')) + 1,
            'status' => $status,
            'active' => true,
            'assigned_at' => now(),
            'assigned_by' => $actorId,
            'dispatched_at' => $status === JourneyLeg::IN_TRANSIT ? now() : null,
        ], $this->tripDetails($lr, $previous, $details)));

        $this->projectStatus($trip->company_id, $lr->id, $status, $actorId, 'trip.assigned');

        return $leg;
    }

    private function tripDetails(Invoice $lr, ?JourneyLeg $previous, ?array $details): array
    {
        $defaults = [
            'from_name' => $previous?->from_name ?? $this->planner->from($lr),
            'to_name' => $previous?->to_name ?? $this->planner->to($lr),
            'no_of_packages' => $previous?->no_of_packages ?? $lr->tr_no_of_articles,
            'actual_weight' => $previous?->actual_weight ?? $lr->tr_actual_weight,
            'charged_weight' => $previous?->charged_weight ?? $lr->tr_charged_weight,
        ];

        foreach ($defaults as $field => $default) {
            $defaults[$field] = $details !== null && array_key_exists($field, $details)
                ? ($details[$field] !== null ? trim((string) $details[$field]) ?: null : null)
                : $default;
        }

        return $defaults;
    }

    public function removePlanning(JourneyLeg $leg, ?int $actorId): void
    {
        abort_unless($leg->trip->status === Trip::PLANNED, 422, 'Only a planned assignment can be removed.');
        $lrId = (int) $leg->lr_invoice_id;
        $companyId = (int) $leg->company_id;
        $leg->delete();

        $awaiting = JourneyLeg::query()->where('lr_invoice_id', $lrId)
            ->where('status', JourneyLeg::TRANSFERRED)->exists();
        $this->projectStatus($companyId, $lrId, $awaiting ? JourneyLeg::AWAITING_TRANSFER : 'BOOKED', $actorId, 'trip.assignment_removed');
    }

    public function close(JourneyLeg $leg, string $legStatus, string $lrStatus, ?int $actorId, string $source, ?string $reason = null): JourneyLeg
    {
        $leg->forceFill([
            'status' => $legStatus,
            'active' => false,
            'ended_at' => now(),
            'ended_by' => $actorId,
            'transfer_reason' => $reason,
        ])->save();
        $this->projectStatus((int) $leg->company_id, (int) $leg->lr_invoice_id, $lrStatus, $actorId, $source);

        return $leg->fresh();
    }

    public function projectStatus(int $companyId, int $lrId, string $status, ?int $actorId, string $source): void
    {
        $entry = LrDispatchEntry::query()->where('company_id', $companyId)->where('invoice_id', $lrId)
            ->lockForUpdate()->first();
        $from = $entry?->status;

        if ($entry === null) {
            $entry = LrDispatchEntry::query()->create([
                'company_id' => $companyId,
                'invoice_id' => $lrId,
                'status' => $status,
                'position' => 0,
                'stage_changed_at' => now(),
            ]);
        } elseif ($from !== $status) {
            $entry->forceFill(['status' => $status, 'stage_changed_at' => now()])->save();
        }

        if ($from !== $status) {
            LrDispatchEvent::query()->create([
                'company_id' => $companyId,
                'invoice_id' => $lrId,
                'actor_id' => $actorId,
                'from_status' => $from,
                'to_status' => $status,
                'source' => $source,
                'changed_at' => now(),
            ]);
        }
    }
}
