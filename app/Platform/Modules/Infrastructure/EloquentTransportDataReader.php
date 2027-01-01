<?php

namespace App\Platform\Modules\Infrastructure;

use App\Domains\Sales\Models\Invoice;
use App\Support\ReportingPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Modules\AiAssistant\Contracts\TransportDataReader;
use Modules\LrReceipts\Application\DispatchBoardQuery;
use Modules\LrReceipts\Application\TrackingQueryService;
use Modules\LrReceipts\Application\TripFinanceQuery;
use Modules\LrReceipts\Application\TripQuery;
use Modules\LrReceipts\Infrastructure\Traccar\TraccarException;
use Modules\LrReceipts\Models\JourneyLeg;
use Modules\LrReceipts\Models\Trip;
use Modules\LrReceipts\Models\TripStop;

class EloquentTransportDataReader implements TransportDataReader
{
    public function __construct(
        private readonly DispatchBoardQuery $board,
        private readonly TripQuery $trips,
        private readonly TripFinanceQuery $finance,
        private readonly TrackingQueryService $tracking,
    ) {}

    public function dispatchBoard(int $companyId, array $filters): array
    {
        $period = $this->period($filters);
        $result = $this->readBoard($companyId, $filters, $period);
        $counts = [];
        foreach (['BOOKED', 'IN_TRANSIT', 'DELIVERED', 'SETTLED'] as $status) {
            $countFilters = [...$filters, 'stage' => null, 'dispatch_status' => $status, 'per_page' => 1];
            $counts[$status] = $this->readBoard($companyId, $countFilters, $period)['paginator']->total();
        }
        $attentionFilters = [...$filters, 'attention_only' => true, 'per_page' => 1];
        unset($attentionFilters['dispatch_status']);
        $attentionTotal = $this->readBoard($companyId, $attentionFilters, $period)['paginator']->total();

        return [
            'stage_counts' => $counts,
            'attention_count' => $attentionTotal,
            'total_matching' => $result['paginator']->total(),
            'period' => $period?->toArray(),
            'cards' => $result['cards']->map(fn (array $card): array => Arr::except($card, ['pdf_url', 'pod_download_url']))->values()->all(),
        ];
    }

    public function searchTrips(int $companyId, array $filters): array
    {
        $period = $this->period($filters);
        $page = $this->trips->paginate($companyId, [
            'search' => $filters['query'] ?? null,
            'status' => $filters['status'] ?? null,
            'per_page' => $filters['limit'] ?? 10,
        ], $period);

        return [
            'total_matching' => $page->total(),
            'period' => $period?->toArray(),
            'trips' => $page->getCollection()->map(fn (Trip $trip): array => $this->tripSummary($trip))->values()->all(),
        ];
    }

    public function findTrip(int $companyId, string $tripNumber): ?array
    {
        $trip = Trip::query()->forCompany($companyId)->where('trip_number', $tripNumber)->first();
        if ($trip === null) {
            return null;
        }
        $trip = $this->trips->detail($trip);
        $cards = $this->board->forTrip($trip)->keyBy('id');

        return [
            ...$this->tripSummary($trip),
            'origin_address' => $trip->origin_address,
            'cancelled_at' => $trip->cancelled_at,
            'cancellation_reason' => $trip->cancellation_reason,
            'selected_device' => $trip->selectedDevice ? [
                'label' => $trip->selectedDevice->label,
                'last_position_at' => $trip->selectedDevice->last_position_at,
            ] : null,
            'stops' => $trip->stops->map(fn (TripStop $stop): array => [
                'id' => $stop->id,
                'sequence' => $stop->sequence,
                'type' => $stop->stop_type,
                'destination' => $stop->destination_name,
                'address' => $stop->address,
                'contact_name' => $stop->contact_name,
                'contact_phone' => $stop->contact_phone,
                'status' => $stop->status,
                'planned_arrival_at' => $stop->planned_arrival_at,
                'arrived_at' => $stop->arrived_at,
                'completed_at' => $stop->completed_at,
                'legs' => $stop->legs->map(function (JourneyLeg $leg) use ($stop, $cards): array {
                    $leg->setRelation('destinationStop', $stop);

                    return $this->journeyLeg($leg, $cards->get($leg->lr_invoice_id));
                })->values()->all(),
            ])->values()->all(),
        ];
    }

    public function lrJourney(int $companyId, string $lrNumber): ?array
    {
        $lr = Invoice::query()->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LR_RECEIPT)->where('invoice_number', $lrNumber)
            ->with(['customer:id,name', 'consigneeCustomer:id,name'])->first();
        if ($lr === null) {
            return null;
        }
        $legs = JourneyLeg::query()->forCompany($companyId)->where('lr_invoice_id', $lr->id)
            ->with(['trip', 'destinationStop', 'deliveryEvents', 'lr.customer', 'lr.consigneeCustomer', 'lr.items'])
            ->orderBy('leg_sequence')->orderBy('id')->get();
        $board = $this->readBoard($companyId, ['search' => $lrNumber, 'include_closed' => true, 'per_page' => 50], null);
        $card = $board['cards']->firstWhere('id', $lr->id);

        return [
            'lr' => [
                'id' => $lr->id,
                'number' => $lr->invoice_number,
                'date' => $lr->invoice_date,
                'consignor' => $lr->tr_consignor ?: $lr->customer?->name,
                'consignee' => $lr->tr_consignee ?: $lr->consigneeCustomer?->name,
                'booked_from' => $lr->tr_from_name,
                'booked_to' => $lr->tr_to_name,
            ],
            'operational_status' => $card['status'] ?? 'BOOKED',
            'board_status' => $card['board_status'] ?? 'BOOKED',
            'pod_status' => $card['pod_status'] ?? null,
            'current_trip' => $card['current_trip'] ?? null,
            'associated_trip' => $card['associated_trip'] ?? null,
            'journey_legs' => $legs->map(fn (JourneyLeg $leg): array => $this->journeyLeg($leg))->values()->all(),
        ];
    }

    public function tripFinance(int $companyId, string $tripNumber): ?array
    {
        $trip = Trip::query()->forCompany($companyId)->where('trip_number', $tripNumber)->first();

        if ($trip === null) {
            return null;
        }
        $detail = $this->finance->detail($trip);
        foreach (['invoice_receipts', 'lr_invoice_lines', 'customer_payments'] as $key) {
            $detail[$key] = $detail[$key]->values()->all();
        }

        return [
            'trip_number' => $trip->trip_number,
            'trip_status' => $trip->status,
            ...$detail,
        ];
    }

    public function tripTracking(int $companyId, string $tripNumber, array $filters): ?array
    {
        $trip = Trip::query()->forCompany($companyId)->where('trip_number', $tripNumber)->first();
        if ($trip === null) {
            return null;
        }
        if ($trip->status !== Trip::DISPATCHED) {
            return ['trip_number' => $trip->trip_number, 'trip_status' => $trip->status, 'tracking_status' => null, 'position' => null];
        }

        try {
            $live = collect($this->tracking->liveTrips($companyId)['trips'])->firstWhere('id', $trip->id);
            $result = $live ?? [
                'number' => $trip->trip_number,
                'status' => 'UNTRACKED',
                'position' => null,
                'lrs' => [],
            ];
            if (! empty($filters['include_history'])) {
                $history = $this->tracking->tripHistory($trip, $filters['from'] ?? null, $filters['to'] ?? null);
                $result['history'] = $history['data'];
                $result['history_meta'] = $history['meta'];
            }

            return $result;
        } catch (TraccarException) {
            return ['error' => 'tracking_unavailable', 'message' => 'The tracking service is unavailable.'];
        } catch (ValidationException $exception) {
            return ['error' => 'invalid_tracking_period', 'message' => collect($exception->errors())->flatten()->first()];
        }
    }

    private function readBoard(int $companyId, array $filters, ?ReportingPeriod $period): array
    {
        return $this->board->index($companyId, [
            'include_closed' => ! empty($filters['include_closed']),
            'dispatch_status' => $filters['stage'] ?? $filters['dispatch_status'] ?? null,
            'attention_only' => ! empty($filters['attention_only']),
            'search' => $filters['query'] ?? $filters['search'] ?? null,
            'customer_id' => $filters['customer_id'] ?? null,
            'vehicle' => $filters['vehicle'] ?? null,
            'pod_status' => $filters['pod_status'] ?? null,
            'per_page' => $filters['limit'] ?? $filters['per_page'] ?? 25,
        ], $period);
    }

    private function period(array $filters): ?ReportingPeriod
    {
        if (empty($filters['from']) || empty($filters['to'])) {
            return null;
        }

        return ReportingPeriod::between(
            CarbonImmutable::createFromFormat('!Y-m-d', $filters['from']),
            CarbonImmutable::createFromFormat('!Y-m-d', $filters['to']),
        );
    }

    private function tripSummary(Trip $trip): array
    {
        $lorry = $trip->lorryReceipt;
        $transporterStatus = $lorry === null ? 'NO_LORRY_RECEIPT' : ((int) ($lorry->challanBill?->due_amount ?? $lorry->due_amount ?? 0) === 0 ? 'PAID' : 'DUE');

        return [
            'id' => $trip->id,
            'trip_number' => $trip->trip_number,
            'status' => $trip->status,
            'vehicle_registration_number' => $trip->vehicle_registration_number,
            'vehicle_type' => $trip->vehicle_type,
            'driver_name' => $trip->driver_name,
            'driver_phone' => $trip->driver_phone,
            'origin' => $trip->origin_name,
            'planned_dispatch_at' => $trip->planned_dispatch_at,
            'dispatched_at' => $trip->dispatched_at,
            'completed_at' => $trip->completed_at,
            'legs_count' => $trip->legs_count ?? $trip->legs->count(),
            'active_legs_count' => $trip->active_legs_count ?? $trip->activeLegs->count(),
            'stops_count' => $trip->stops_count ?? $trip->stops->count(),
            'lorry_receipt_number' => $trip->lorryReceipt?->invoice_number,
            'transporter_document_status' => $transporterStatus,
        ];
    }

    private function journeyLeg(JourneyLeg $leg, ?array $card = null): array
    {
        $lr = $leg->lr;
        $line = $lr?->items?->first();

        return [
            'id' => $leg->id,
            'sequence' => $leg->leg_sequence,
            'status' => $leg->status,
            'active' => $leg->active,
            'trip' => $leg->trip ? [
                'id' => $leg->trip->id,
                'number' => $leg->trip->trip_number,
                'status' => $leg->trip->status,
                'vehicle' => $leg->trip->vehicle_registration_number,
                'driver' => $leg->trip->driver_name,
            ] : null,
            'destination_stop' => $leg->destinationStop ? [
                'id' => $leg->destinationStop->id,
                'destination' => $leg->destinationStop->destination_name,
                'type' => $leg->destinationStop->stop_type,
                'status' => $leg->destinationStop->status,
            ] : null,
            'assigned_at' => $leg->assigned_at,
            'dispatched_at' => $leg->dispatched_at,
            'ended_at' => $leg->ended_at,
            'transfer_reason' => $leg->transfer_reason,
            'lr' => $lr ? [
                'id' => $lr->id,
                'number' => $lr->invoice_number,
                'customer' => $lr->customer?->name,
                'consignee' => $lr->tr_consignee ?: $lr->consigneeCustomer?->name,
            ] : null,
            'trip_details' => $lr ? [
                'from' => $leg->from_name ?? $lr->tr_from_name ?? $line?->tr_from_name,
                'to' => $leg->to_name ?? $lr->tr_to_name ?? $line?->tr_to_name,
                'packages' => $leg->no_of_packages ?? $lr->tr_no_of_articles,
                'actual_weight' => $leg->actual_weight ?? $lr->tr_actual_weight,
                'charged_weight' => $leg->charged_weight ?? $lr->tr_charged_weight,
            ] : null,
            'operational_status' => $card['status'] ?? null,
            'board_status' => $card['board_status'] ?? null,
            'pod_status' => $card['pod_status'] ?? null,
            'billing_status' => $card['billing_status'] ?? null,
            'tracking_status' => $card['tracking_status'] ?? null,
            'delivery_events' => $leg->deliveryEvents->map(fn ($event): array => [
                'outcome' => $event->outcome,
                'receiver_name' => $event->receiver_name,
                'receiver_phone' => $event->receiver_phone,
                'occurred_at' => $event->occurred_at,
                'reason' => $event->reason,
                'notes' => $event->notes,
                'follow_up_due_at' => $event->follow_up_due_at,
            ])->values()->all(),
        ];
    }
}
