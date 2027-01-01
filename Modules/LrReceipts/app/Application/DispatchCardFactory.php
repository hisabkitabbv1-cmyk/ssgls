<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Purchases\Models\Bill;
use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\LrReceipts\Models\LrTrackingDevice;

class DispatchCardFactory
{
    public function __construct(private readonly TripStopPlanner $routes) {}

    public function make(Invoice $lr, array $maps): array
    {
        $leg = $maps['legs']->get($lr->id);
        $trip = $leg?->trip;
        $associatedTrip = $trip ?: $maps['latestLegs']->get($lr->id)?->trip;
        $billingEntry = $maps['billing']->get($lr->id);
        $billingItems = $billingEntry instanceof Collection ? $billingEntry : collect([$billingEntry])->filter();
        $receipts = $billingItems->pluck('invoice')->filter()->unique('id')->values();
        $receipt = $receipts->first();
        $pod = $maps['pods']->get($lr->id);
        $podDownload = $maps['podDownloads']->get($lr->id);
        $bills = $maps['bills'] ?? collect();
        $lorries = $this->linkedLorries($lr->id, $trip, $associatedTrip, $maps['lorriesByLr'] ?? collect());
        $followUp = $maps['followUps']->get($lr->id);
        $status = $lr->dispatch_status ?: 'BOOKED';
        $billingStatus = $this->billingStatus($receipts);
        $final = in_array($status, ['DELIVERED', 'UNDELIVERED', 'RETURNED', 'CANCELLED'], true);

        $podStatus = $pod?->status ?: ($lr->tr_pod_required ? 'MISSING' : null);
        $billingOverdue = $receipts->contains(
            fn (Invoice $inv): bool => $inv->due_date !== null && (int) $inv->due_amount > 0 && Carbon::parse($inv->due_date)->isPast(),
        );
        [$lorryReceiptStatus, $supplierSettled, $hasLorryPayment] = $this->transporterState($lorries, $bills, $trip !== null);
        $boardStatus = $this->boardStatus($status, $billingStatus, $supplierSettled, $hasLorryPayment);
        $card = [
            'id' => $lr->id,
            'number' => $lr->invoice_number,
            'pdf_url' => $lr->invoice_pdf_url,
            'date' => $lr->invoice_date,
            'from' => $this->routes->from($lr),
            'to' => $this->routes->to($lr),
            'customer_id' => $lr->customer_id,
            'consignor' => $lr->customer?->name,
            'consignee' => $lr->consigneeCustomer?->name,
            'packages' => $lr->tr_no_of_articles,
            'status' => $status,
            'board_status' => $boardStatus,
            'stage_changed_at' => $lr->stage_changed_at,
            'current_trip' => $trip ? ['id' => $trip->id, 'number' => $trip->trip_number, 'status' => $trip->status] : null,
            'associated_trip' => $associatedTrip ? ['id' => $associatedTrip->id, 'number' => $associatedTrip->trip_number, 'status' => $associatedTrip->status] : null,
            'current_leg_id' => $leg?->id,
            'vehicle' => $trip?->vehicle_registration_number ?: $lorries->first()?->tr_lorry_no,
            'driver' => $trip?->driver_name,
            'next_stop' => $leg?->destinationStop ? [
                'id' => $leg->destinationStop->id,
                'name' => $leg->destinationStop->destination_name,
                'type' => $leg->destinationStop->stop_type,
            ] : null,
            'pod_status' => $podStatus,
            'pod_download_url' => $podDownload ? "/api/v1/invoices/{$lr->id}/pod/{$podDownload->id}" : null,
            'billing_status' => $billingStatus,
            'billing_receipt_id' => $receipt?->id,
            'billing_overdue' => $billingOverdue,
            'lorry_receipt_status' => $lorryReceiptStatus,
            'tracking_status' => $final || LegacyLrCutoff::includes($lr) ? null : $this->trackingStatus($trip?->selectedDevice),
            'follow_up' => $followUp ? ['assigned_to' => $followUp->assigned_to, 'due_date' => $followUp->due_date, 'resolved_at' => $followUp->resolved_at] : null,
        ];
        $card['flags'] = $this->attentionFlags($card);
        $card['needs_attention'] = $card['flags'] !== [];

        return $card;
    }

    /** @return list<string> */
    private function attentionFlags(array $card): array
    {
        $flags = [];
        if ($card['board_status'] === 'BOOKED' && $card['current_trip'] === null) {
            $flags[] = 'unassigned';
        }
        if ($card['lorry_receipt_status'] === 'NO_LORRY_RECEIPT') {
            $flags[] = 'no_lorry_receipt';
        }
        if ($card['pod_status'] === 'MISSING' || $card['pod_status'] === 'PENDING') {
            $flags[] = $card['pod_status'] === 'MISSING' ? 'pod_missing' : 'pod_review';
        }
        if ($card['board_status'] === 'DELIVERED' && $card['billing_status'] === 'UNBILLED') {
            $flags[] = 'not_invoiced';
        }
        if ($card['billing_overdue']) {
            $flags[] = 'invoice_overdue';
        }
        if (in_array($card['lorry_receipt_status'], ['DUE', 'PARTIALLY_PAID'], true)) {
            $flags[] = 'owner_due';
        }
        if ($card['status'] === 'AWAITING_TRANSFER') {
            $flags[] = 'awaiting_transfer';
        }
        if (in_array($card['status'], ['UNDELIVERED', 'RETURNED', 'CANCELLED'], true)) {
            $flags[] = 'delivery_exception';
        }

        return $flags;
    }

    private function boardStatus(string $status, string $billingStatus, bool $supplierSettled, bool $hasLorryPayment): string
    {
        if ($billingStatus === 'PAID' && $supplierSettled) {
            return 'SETTLED';
        }

        if ($billingStatus !== 'UNBILLED' || $status === 'DELIVERED') {
            return 'DELIVERED';
        }

        if ($hasLorryPayment || $status === 'IN_TRANSIT') {
            return 'IN_TRANSIT';
        }

        return 'BOOKED';
    }

    private function billingStatus(Collection $receipts): string
    {
        if ($receipts->isEmpty()) {
            return 'UNBILLED';
        }

        if ($receipts->every(fn (Invoice $receipt): bool => (int) $receipt->due_amount === 0)) {
            return 'PAID';
        }

        $hasPayment = $receipts->contains(
            fn (Invoice $receipt): bool => (int) $receipt->due_amount < (int) $receipt->total,
        );

        return $hasPayment ? 'PARTIALLY_PAID' : 'DUE';
    }

    private function linkedLorries(int $lrId, mixed $trip, mixed $associatedTrip, Collection $lorriesByLr): Collection
    {
        $fromLinks = $lorriesByLr->get($lrId, collect());

        return collect([$trip?->lorryReceipt, $associatedTrip?->lorryReceipt])
            ->filter()
            ->merge($fromLinks instanceof Collection ? $fromLinks : collect())
            ->unique('id')
            ->values();
    }

    /** @return array{0: ?string, 1: bool, 2: bool} */
    private function transporterState(Collection $lorries, Collection $bills, bool $hasActiveTrip): array
    {
        if ($lorries->isEmpty()) {
            return [$hasActiveTrip ? 'NO_LORRY_RECEIPT' : null, true, false];
        }

        $hasPayment = false;
        $allPaid = true;

        foreach ($lorries as $lorry) {
            /** @var Bill|null $bill */
            $bill = $lorry->tr_bill_id ? $bills->get($lorry->tr_bill_id) : null;
            $advance = (int) $lorry->tr_advance_amount;
            $finalPaid = (int) $lorry->tr_final_amount_paid;

            if ($bill !== null) {
                $due = (int) $bill->due_amount;
                $billPaid = max(0, (int) $bill->total - $due);
                if ($advance > 0 || $finalPaid > 0 || $billPaid > 0) {
                    $hasPayment = true;
                }
                if ($due > 0) {
                    $allPaid = false;
                }
            } else {
                $paid = $advance + $finalPaid;
                $net = max((int) $lorry->tr_net_amount_payable, (int) $lorry->tr_lorry_hire_amount, 0);
                if ($paid > 0) {
                    $hasPayment = true;
                }
                if ($net > $paid) {
                    $allPaid = false;
                }
            }
        }

        $status = $allPaid ? 'PAID' : ($hasPayment ? 'PARTIALLY_PAID' : 'DUE');

        return [$status, $allPaid, $hasPayment];
    }

    private function trackingStatus(?LrTrackingDevice $device): string
    {
        if ($device === null) {
            return 'UNTRACKED';
        }
        if ($device->last_position_at === null) {
            return 'WAITING';
        }
        $age = now()->diffInSeconds($device->last_position_at);

        return $age > 900 ? 'OFFLINE' : ($age > 300 ? 'STALE' : 'LIVE');
    }
}
