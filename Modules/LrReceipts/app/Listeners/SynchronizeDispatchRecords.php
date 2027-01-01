<?php

namespace Modules\LrReceipts\Listeners;

use App\Domains\Purchases\Models\Bill;
use App\Domains\Sales\Models\Invoice;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\LrReceipts\Application\LrDispatchService;
use Modules\LrReceipts\Application\LrPodService;
use Modules\LrReceipts\Models\JourneyLeg;
use Modules\LrReceipts\Models\LorryReceiptLrLink;
use Modules\LrReceipts\Models\LrDispatchEntry;
use Modules\LrReceipts\Models\LrPodReview;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Schedule authoritative stage updates only after their records commit. */
class SynchronizeDispatchRecords
{
    public function __construct(private readonly LrDispatchService $dispatch) {}

    public function register(): void
    {
        Invoice::saved(fn (Invoice $invoice) => $this->scheduleCurrentInvoice($invoice));
        Invoice::updating(fn (Invoice $invoice) => $this->schedulePreviousInvoice($invoice));
        Invoice::deleting(fn (Invoice $invoice) => $this->scheduleInvoiceDeletion($invoice));
        Bill::saved(fn (Bill $bill) => $this->scheduleCurrentBill($bill));
        Bill::deleting(fn (Bill $bill) => $this->schedulePreviousBill($bill));
        Media::created(fn (Media $media) => $this->schedulePod($media));
        Media::deleted(function (Media $media): void {
            if ($media->collection_name === LrPodService::COLLECTION && Schema::hasTable('lr_pod_reviews')) {
                LrPodReview::query()->where('media_id', $media->id)->delete();
            }
            $this->schedulePod($media);
        });
    }

    public function synchronizeNow(int $companyId, array $lrIds, string $source, array $previousLrIds = []): void
    {
        if ($this->ready($companyId)) {
            $this->dispatch->syncLrs($companyId, [...$previousLrIds, ...$lrIds], $this->actorId(), $source);
        }
    }

    public function synchronizeInvoiceNow(Invoice $invoice, array $previousLrIds = []): void
    {
        $this->synchronizeNow((int) $invoice->company_id, $this->invoiceLrIds($invoice), 'invoice.saved', $previousLrIds);
    }

    private function scheduleCurrentInvoice(Invoice $invoice): void
    {
        if (! in_array($invoice->type, [Invoice::TYPE_LR_RECEIPT, Invoice::TYPE_LORRY_RECEIPT, Invoice::TYPE_INVOICE_RECEIPT], true)) {
            return;
        }

        $invoiceId = (int) $invoice->id;
        $companyId = (int) $invoice->company_id;
        $this->afterCommit($companyId, function (?int $actorId) use ($invoiceId): void {
            $invoice = Invoice::query()->find($invoiceId);

            if ($invoice) {
                $this->dispatch->syncLrs((int) $invoice->company_id, $this->invoiceLrIds($invoice), $actorId, 'invoice.saved');
            }
        });
    }

    private function schedulePreviousInvoice(Invoice $invoice): void
    {
        if (in_array($invoice->type, [Invoice::TYPE_LORRY_RECEIPT, Invoice::TYPE_INVOICE_RECEIPT], true)) {
            $this->scheduleIds((int) $invoice->company_id, $this->invoiceLrIds($invoice), 'invoice.removed_link');
        }
    }

    private function scheduleInvoiceDeletion(Invoice $invoice): void
    {
        if ($invoice->type !== Invoice::TYPE_LR_RECEIPT) {
            $this->schedulePreviousInvoice($invoice);

            return;
        }

        $invoiceId = (int) $invoice->id;
        DB::afterCommit(function () use ($invoiceId): void {
            if (Schema::hasTable('lr_dispatch_entries')) {
                LrDispatchEntry::query()->where('invoice_id', $invoiceId)->delete();
            }
        });
    }

    private function scheduleCurrentBill(Bill $bill): void
    {
        $billId = (int) $bill->id;
        $companyId = (int) $bill->company_id;
        $this->afterCommit($companyId, function (?int $actorId) use ($billId, $companyId): void {
            $lorryIds = Invoice::query()->where('company_id', $companyId)
                ->where('type', Invoice::TYPE_LORRY_RECEIPT)->where('tr_bill_id', $billId)->pluck('id');
            $this->dispatch->syncLrs($companyId, $this->lorryLrIds($companyId, $lorryIds->all()), $actorId, 'owner_bill.saved');
        });
    }

    private function schedulePreviousBill(Bill $bill): void
    {
        $lorryIds = Invoice::query()->where('company_id', $bill->company_id)
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)->where('tr_bill_id', $bill->id)->pluck('id');
        $this->scheduleIds((int) $bill->company_id, $this->lorryLrIds((int) $bill->company_id, $lorryIds->all()), 'owner_bill.deleted');
    }

    private function schedulePod(Media $media): void
    {
        if ($media->collection_name !== LrPodService::COLLECTION || $media->model_type !== (new Invoice)->getMorphClass()) {
            return;
        }

        $invoiceId = (int) $media->model_id;
        DB::afterCommit(function () use ($invoiceId): void {
            $lr = Invoice::query()->whereKey($invoiceId)->where('type', Invoice::TYPE_LR_RECEIPT)->first(['id', 'company_id']);

            if ($lr && $this->ready((int) $lr->company_id)) {
                $this->dispatch->syncLrs((int) $lr->company_id, [(int) $lr->id], $this->actorId(), 'pod.changed');
            }
        });
    }

    /** @return list<int> */
    private function invoiceLrIds(Invoice $invoice): array
    {
        $ids = match ($invoice->type) {
            Invoice::TYPE_LR_RECEIPT => [(int) $invoice->id],
            Invoice::TYPE_LORRY_RECEIPT => $this->lorryLrIds((int) $invoice->company_id, [(int) $invoice->id]),
            Invoice::TYPE_INVOICE_RECEIPT => $invoice->items()
                ->whereNotNull('source_lr_invoice_id')->pluck('source_lr_invoice_id')->all(),
            default => [],
        };

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * @param  array<int, int>  $lorryIds
     * @return list<int>
     */
    private function lorryLrIds(int $companyId, array $lorryIds): array
    {
        if ($lorryIds === []) {
            return [];
        }

        $linked = LorryReceiptLrLink::query()->whereIn('lorry_invoice_id', $lorryIds)->pluck('lr_invoice_id')->all();
        $tripLinked = JourneyLeg::query()
            ->join('lr_trips', 'lr_trips.id', '=', 'lr_journey_legs.trip_id')
            ->where('lr_journey_legs.company_id', $companyId)
            ->whereIn('lr_trips.lorry_invoice_id', $lorryIds)
            ->pluck('lr_journey_legs.lr_invoice_id')
            ->all();

        return array_values(array_unique(array_map('intval', array_merge($linked, $tripLinked))));
    }

    /** @param array<int, int> $lrIds */
    private function scheduleIds(int $companyId, array $lrIds, string $source): void
    {
        if ($lrIds !== []) {
            $this->afterCommit($companyId, function (?int $actorId) use ($companyId, $lrIds, $source): void {
                $this->dispatch->syncLrs($companyId, $lrIds, $actorId, $source);
            });
        }
    }

    private function afterCommit(int $companyId, callable $callback): void
    {
        $actorId = $this->actorId();
        DB::afterCommit(function () use ($companyId, $callback, $actorId): void {
            if ($this->ready($companyId)) {
                $callback($actorId);
            }
        });
    }

    private function ready(int $companyId): bool
    {
        return ModuleSwitch::lrReceipts($companyId)
            && Schema::hasTable('lr_dispatch_entries')
            && Schema::hasTable('lr_dispatch_events')
            && Schema::hasTable('lorry_receipt_lr_links')
            && Schema::hasColumn('invoice_items', 'source_lr_invoice_id');
    }

    private function actorId(): ?int
    {
        return Auth::id() === null ? null : (int) Auth::id();
    }
}
