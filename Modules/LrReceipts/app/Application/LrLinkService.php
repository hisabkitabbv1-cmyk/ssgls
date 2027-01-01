<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\LrReceipts\Listeners\SynchronizeDispatchRecords;
use Modules\LrReceipts\Models\LorryReceiptLrLink;
use Modules\LrReceipts\Models\Trip;

/**
 * Ties invoice receipts and lorry receipts to the LR receipts they use.
 *
 * An LR receipt is identified by its LR number (its invoice number). A typed
 * number must name an existing LR receipt of the same company, or the save is
 * refused. An LR may be billed on one invoice receipt only; a lorry receipt may
 * list several LRs, but never the same LR twice.
 *
 * Callers run these checks inside the same transaction as the save, and the LR
 * row is locked while it is checked, so two users cannot bill one LR at once.
 */
final class LrLinkService
{
    public function __construct(private readonly SynchronizeDispatchRecords $dispatchRecords) {}

    /**
     * Check an invoice receipt's lines and attach each to its LR receipt.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     *
     * @throws ValidationException
     */
    public function prepareInvoiceReceiptItems(int $companyId, ?int $invoiceId, array $items, ?int $customerId = null): array
    {
        $seen = [];

        foreach ($items as $index => $item) {
            $number = trim((string) ($item['tr_consignment_number'] ?? ''));

            if ($number === '') {
                throw ValidationException::withMessages([
                    "items.{$index}.tr_consignment_number" => ['lr_number_required'],
                ]);
            }

            $lr = $this->findLockedLr($companyId, $number);

            if ($lr === null) {
                throw ValidationException::withMessages([
                    "items.{$index}.tr_consignment_number" => ['lr_number_not_found'],
                ]);
            }
            $allowedCustomers = array_values(array_filter([
                (int) $lr->customer_id,
                (int) ($lr->consignee_customer_id ?? 0),
            ]));
            if ($customerId !== null && ! in_array($customerId, $allowedCustomers, true)) {
                throw ValidationException::withMessages([
                    "items.{$index}.tr_consignment_number" => ['lr_customer_mismatch'],
                ]);
            }

            if (isset($seen[$lr->id])) {
                throw ValidationException::withMessages([
                    "items.{$index}.tr_consignment_number" => ['lr_repeated_in_receipt'],
                ]);
            }

            if ($this->billedOnInvoiceReceipt($lr->id, $invoiceId)) {
                throw ValidationException::withMessages([
                    "items.{$index}.tr_consignment_number" => ['lr_already_billed'],
                ]);
            }

            $seen[$lr->id] = true;

            $items[$index]['tr_consignment_number'] = $lr->invoice_number;
            $items[$index]['source_lr_invoice_id'] = $lr->id;
        }

        return $items;
    }

    /**
     * Resolve the LR numbers typed on a lorry receipt, in the order typed.
     *
     * Numbers may be separated by commas or spaces. The returned LR receipts
     * are what `syncLorryLinks()` stores and what the readable list is built
     * from.
     *
     * An LR may be on one lorry receipt only. `$exceptLorryId` is the lorry being
     * saved, so its own LRs do not count against it.
     *
     * @return list<Invoice>
     *
     * @throws ValidationException
     */
    public function resolveLorryLrs(int $companyId, string $typed, ?int $exceptLorryId = null): array
    {
        $numbers = preg_split('/[\s,]+/', trim($typed), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $lrs = [];
        $seen = [];

        foreach ($numbers as $number) {
            $lr = $this->findLockedLr($companyId, $number);

            if ($lr === null) {
                throw ValidationException::withMessages([
                    'tr_received_no_bilties' => ['lr_number_not_found'],
                ]);
            }

            if (isset($seen[$lr->id])) {
                throw ValidationException::withMessages([
                    'tr_received_no_bilties' => ['lr_repeated_in_receipt'],
                ]);
            }

            $seen[$lr->id] = true;
            $lrs[] = $lr;
        }

        return $lrs;
    }

    /** @return list<Invoice> */
    public function resolveTripLorryLrs(Trip $trip, string $typed): array
    {
        $lrs = $this->resolveLorryLrs((int) $trip->company_id, $typed);
        $actual = collect($lrs)->pluck('id')->sort()->values();
        $expected = $trip->legs()->pluck('lr_invoice_id')->unique()->sort()->values();
        if ($actual->all() !== $expected->all()) {
            throw ValidationException::withMessages([
                'tr_received_no_bilties' => 'The financial LR list must match the Trip manifest. Change the manifest through Trip planning instead.',
            ]);
        }

        return $lrs;
    }

    public function attachToTrip(Trip $trip, Invoice $lorry): void
    {
        $occupied = Trip::query()->forCompany((int) $trip->company_id)->where('lorry_invoice_id', $lorry->id)
            ->whereKeyNot($trip->id)->exists();
        if ($occupied || ($trip->lorry_invoice_id !== null && (int) $trip->lorry_invoice_id !== (int) $lorry->id)) {
            throw ValidationException::withMessages(['lr_trip_id' => 'A Trip and Lorry Receipt can only be linked one-to-one.']);
        }
        $trip->forceFill(['lorry_invoice_id' => $lorry->id])->save();
    }

    /**
     * Replace the lorry receipt's LR links with the ones just resolved.
     *
     * @param  list<Invoice>  $lrs
     */
    public function syncLorryLinks(Invoice $lorry, array $lrs): void
    {
        $previousLrIds = LorryReceiptLrLink::query()
            ->where('lorry_invoice_id', $lorry->id)->pluck('lr_invoice_id')->all();

        LorryReceiptLrLink::query()
            ->where('lorry_invoice_id', $lorry->id)
            ->delete();

        foreach ($lrs as $lr) {
            LorryReceiptLrLink::query()->create([
                'company_id' => $lorry->company_id,
                'lorry_invoice_id' => $lorry->id,
                'lr_invoice_id' => $lr->id,
            ]);
        }

        $currentLrIds = collect($lrs)->pluck('id')->all();
        DB::afterCommit(fn () => $this->dispatchRecords->synchronizeNow(
            (int) $lorry->company_id,
            $currentLrIds,
            'lorry.links',
            $previousLrIds,
        ));
    }

    /**
     * Drop a deleted lorry receipt's links. Invoice receipts need no cleanup:
     * an LR is free again once the receipt that billed it is gone.
     *
     * @param  iterable<int>  $lorryIds
     */
    public function forgetLorries(iterable $lorryIds): void
    {
        $lorryIds = collect($lorryIds)->filter()->unique()->values()->all();

        if ($lorryIds === []) {
            return;
        }

        $previous = LorryReceiptLrLink::query()->whereIn('lorry_invoice_id', $lorryIds)
            ->get(['company_id', 'lr_invoice_id'])->groupBy('company_id');

        LorryReceiptLrLink::query()
            ->whereIn('lorry_invoice_id', $lorryIds)
            ->delete();

        foreach ($previous as $companyId => $rows) {
            DB::afterCommit(fn () => $this->dispatchRecords->synchronizeNow(
                (int) $companyId,
                $rows->pluck('lr_invoice_id')->all(),
                'lorry.deleted',
            ));
        }
    }

    /**
     * The LR numbers a lorry receipt lists, in the order they were typed.
     */
    public function numberList(array $lrs): string
    {
        return implode(', ', array_map(
            static fn (Invoice $lr): string => (string) $lr->invoice_number,
            $lrs,
        ));
    }

    /**
     * The LR receipt with this number in the company, locked for the rest of
     * the transaction. Null when no LR receipt has the number.
     */
    private function findLockedLr(int $companyId, string $number): ?Invoice
    {
        return Invoice::query()
            ->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->whereRaw('lower(invoice_number) = ?', [mb_strtolower(trim($number))])
            ->lockForUpdate()
            ->first();
    }

    /**
     * Whether a lorry receipt other than the given one already carries this LR.
     */
    public function carriedOnLorry(int $lrId, ?int $exceptLorryId): bool
    {
        return LorryReceiptLrLink::query()
            ->where('lr_invoice_id', $lrId)
            ->when($exceptLorryId !== null, fn ($query) => $query->where('lorry_invoice_id', '!=', $exceptLorryId))
            ->exists();
    }

    /**
     * The lorry receipt that carries this LR, other than the given one, if any.
     */
    public function lorryCarrying(int $lrId, ?int $exceptLorryId): ?Invoice
    {
        $link = LorryReceiptLrLink::query()
            ->where('lr_invoice_id', $lrId)
            ->when($exceptLorryId !== null, fn ($query) => $query->where('lorry_invoice_id', '!=', $exceptLorryId))
            ->first();

        return $link ? Invoice::query()->find($link->lorry_invoice_id) : null;
    }

    /**
     * Whether an invoice receipt other than the given one already bills this LR.
     */
    private function billedOnInvoiceReceipt(int $lrId, ?int $exceptInvoiceId): bool
    {
        return Invoice::query()
            ->where('type', Invoice::TYPE_INVOICE_RECEIPT)
            ->when($exceptInvoiceId !== null, fn ($query) => $query->whereNot('id', $exceptInvoiceId))
            ->whereHas('items', fn ($query) => $query->where('source_lr_invoice_id', $lrId))
            ->exists();
    }
}
