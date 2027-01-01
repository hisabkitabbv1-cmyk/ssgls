<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Application\Composition\InvoiceAttributes;
use App\Domains\Sales\Application\InvoiceService;
use App\Domains\Sales\Application\SerialNumberService;
use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Modules\LrReceipts\Models\LorryPartyProfile;
use Modules\LrReceipts\Models\Trip;

class TripLorryReceiptService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly TripStopPlanner $planner,
    ) {}

    public function sync(Trip $trip, ?array $data, ?int $actorId): Invoice
    {
        $trip->loadMissing(['legs.lr', 'stops', 'lorryReceipt']);
        $receipt = $trip->lorryReceipt;
        $profiles = $this->profiles($trip, $data, $receipt);
        $paidTo = $profiles->firstWhere('id', (int) ($data['paid_to_profile_id'] ?? $this->paidToProfileId($receipt, $profiles)));

        if (! $paidTo || ! $paidTo->customer_id) {
            throw ValidationException::withMessages(['paid_to_profile_id' => 'Select Paid To from the selected Owner, Driver, or Broker.']);
        }

        $hire = (int) ($data['lorry_hire_amount'] ?? $receipt?->tr_lorry_hire_amount ?? 0);
        $advance = (int) ($data['advance_amount'] ?? $receipt?->tr_advance_amount ?? 0);
        $finalPaid = (int) ($data['final_amount_paid'] ?? $receipt?->tr_final_amount_paid ?? 0);
        $balance = max($hire - $advance, 0);
        $numbers = $trip->legs->pluck('lr.invoice_number')->filter()->unique()->implode(', ');
        $legs = $trip->legs->sortBy('id')->values();
        $singleLeg = $legs->count() === 1 ? $legs->first() : null;
        $firstLeg = $legs->first();
        $lastLeg = $legs->last();
        $input = array_merge($receipt?->getAttributes() ?? [], [
            'type' => Invoice::TYPE_LORRY_RECEIPT,
            'lr_trip_id' => $trip->id,
            'customer_id' => $paidTo->customer_id,
            'invoice_date' => $receipt?->getRawOriginal('invoice_date') ?: now()->toDateString(),
            'due_date' => $receipt?->getRawOriginal('due_date') ?: now()->toDateString(),
            'invoice_number' => $receipt?->invoice_number ?: $this->nextNumber($trip->company_id, $paidTo->customer_id),
            'template_name' => $receipt?->template_name ?: 'invoice',
            'discount' => 0,
            'discount_val' => 0,
            'items' => [],
            'taxes' => [],
            'tr_received_no_bilties' => $numbers,
            'tr_from_name' => $firstLeg?->from_name ?: ($firstLeg?->lr ? $this->planner->from($firstLeg->lr) : $trip->origin_name),
            'tr_to_name' => $lastLeg?->to_name ?: ($lastLeg?->lr ? $this->planner->to($lastLeg->lr) : $trip->stops->last()?->destination_name),
            'tr_no_of_packages' => $singleLeg?->no_of_packages ?? $singleLeg?->lr?->tr_no_of_articles,
            'tr_actual_weight' => $singleLeg?->actual_weight ?? $singleLeg?->lr?->tr_actual_weight,
            'tr_charged_weight' => $singleLeg?->charged_weight ?? $singleLeg?->lr?->tr_charged_weight,
            'tr_lorry_no' => $trip->vehicle_registration_number,
            'tr_truck_no' => $trip->vehicle_registration_number,
            'tr_paid_to' => $paidTo->name,
            'tr_final_paid_to' => $paidTo->name,
            'tr_lorry_hire_amount' => $hire,
            'tr_advance_amount' => $advance,
            'tr_advance_on' => $advance > 0 ? ($receipt?->tr_advance_on ?: now()->toDateString()) : null,
            'tr_final_amount_paid' => $finalPaid,
            'tr_final_balance_on' => $finalPaid > 0 ? ($receipt?->tr_final_balance_on ?: now()->toDateString()) : null,
            'tr_balance_amount' => $balance,
            'tr_net_amount_payable' => $hire,
        ]);

        foreach (['owner', 'driver', 'broker'] as $type) {
            $profile = $profiles->first(fn (LorryPartyProfile $candidate): bool => strtolower((string) $candidate->type) === $type);
            $input["tr_{$type}_profile_id"] = $profile?->id;
            $input["tr_{$type}_name"] = $profile?->name;
            $input["tr_{$type}_phone"] = $profile?->phone;
            $input["tr_{$type}_address"] = $profile?->address;
            $input["tr_{$type}_bank_account_no"] = $profile?->bank_account_no;
        }

        $owner = $profiles->firstWhere('id', $input['tr_owner_profile_id']);
        $driver = $profiles->firstWhere('id', $input['tr_driver_profile_id']);
        $broker = $profiles->firstWhere('id', $input['tr_broker_profile_id']);
        $input['tr_owner_pan_no'] = $owner?->pan_number;
        $input['tr_driver_licence_no'] = $driver?->licence_no;
        $input['tr_driver_licence_date'] = $driver?->licence_date;
        $input['tr_driver_rto_address'] = $driver?->rto_address;
        $input['tr_driver_valid_up_to'] = $driver?->valid_up_to;
        $input['tr_broker_pan_no'] = $broker?->pan_number;
        $input['tr_advice_date'] = $broker?->advice_date;

        $attributes = InvoiceAttributes::fromInput($input, $trip->company_id, $actorId);

        return $receipt
            ? $this->invoices->update($receipt, $attributes, [], [])
            : $this->invoices->create($attributes, [], []);
    }

    private function profiles(Trip $trip, ?array $data, ?Invoice $receipt): Collection
    {
        $ids = collect(['owner', 'driver', 'broker'])->map(function (string $type) use ($trip, $data, $receipt): ?int {
            $default = $type === 'driver' ? $trip->driver_profile_id : $receipt?->{"tr_{$type}_profile_id"};

            return isset($data["{$type}_profile_id"])
                ? (int) $data["{$type}_profile_id"]
                : ($default ? (int) $default : null);
        })->filter()->unique()->values();

        $profiles = LorryPartyProfile::query()->forCompany((int) $trip->company_id)->whereIn('id', $ids)->get();
        foreach (['owner', 'driver', 'broker'] as $type) {
            if (empty($data["{$type}_profile_id"])) {
                continue;
            }
            $id = (int) $data["{$type}_profile_id"];
            $valid = $profiles->contains(fn (LorryPartyProfile $profile): bool => (int) $profile->id === $id && strtolower((string) $profile->type) === $type);
            abort_unless($valid, 404);
        }

        return $profiles;
    }

    private function paidToProfileId(?Invoice $receipt, Collection $profiles): ?int
    {
        if (! $receipt) {
            return null;
        }

        return $profiles->firstWhere('customer_id', $receipt->customer_id)?->id;
    }

    private function nextNumber(int $companyId, int $customerId): string
    {
        return (new SerialNumberService)
            ->setCompany($companyId)
            ->setCustomer($customerId)
            ->setModel(new Invoice)
            ->setSettingKey('lorry_receipt_number_format')
            ->setSequenceScope(['type' => Invoice::TYPE_LORRY_RECEIPT])
            ->getNextNumber();
    }
}
