<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Purchases\Models\Bill;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Support\ReportingPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\LrReceipts\Models\JourneyLeg;
use Modules\LrReceipts\Models\LorryReceiptLrLink;
use Modules\LrReceipts\Models\LrDispatchEntry;
use Modules\LrReceipts\Models\LrDispatchFollowup;
use Modules\LrReceipts\Models\LrPodReview;
use Modules\LrReceipts\Models\Trip;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class DispatchBoardQuery
{
    public const SORT_FIELDS = [
        'invoice_date' => 'invoices.invoice_date',
        'invoice_number' => 'invoices.invoice_number',
        'dispatch_status' => 'lr_dispatch_entries.status',
    ];

    public function __construct(private readonly DispatchCardFactory $cards) {}

    public function index(int $companyId, array $filters, ?ReportingPeriod $period): array
    {
        $query = Invoice::query()->where('invoices.company_id', $companyId)
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->with(['items', 'customer', 'consigneeCustomer'])
            ->leftJoin('lr_dispatch_entries', 'invoices.id', '=', 'lr_dispatch_entries.invoice_id')
            ->select('invoices.*', 'lr_dispatch_entries.status as dispatch_status', 'lr_dispatch_entries.stage_changed_at');

        $boardStatus = $filters['dispatch_status'] ?? null;
        if (empty($filters['include_closed']) && empty($filters['exceptions'])) {
            $query->where(function ($query): void {
                $query->whereNull('lr_dispatch_entries.status')
                    ->orWhereNotIn('lr_dispatch_entries.status', ['CANCELLED', 'RETURNED']);
            });
        }
        if ($boardStatus !== null) {
            $this->constrainBoardStatus($query, $companyId, $boardStatus);
        }
        if (! empty($filters['exceptions'])) {
            $query->whereIn('lr_dispatch_entries.status', ['UNDELIVERED', 'RETURNED', 'CANCELLED']);
        }
        if (! empty($filters['customer_id'])) {
            $query->where('invoices.customer_id', (int) $filters['customer_id']);
        }
        if (! empty($filters['pod_status'])) {
            $reviewed = LrPodReview::query()->where('company_id', $companyId)->pluck('invoice_id');
            if ($filters['pod_status'] === 'MISSING') {
                $query->where('invoices.tr_pod_required', true)->whereNotIn('invoices.id', $reviewed);
            } else {
                $latest = LrPodReview::query()->selectRaw('MAX(id)')->where('company_id', $companyId)->groupBy('invoice_id');
                $query->whereIn('invoices.id', LrPodReview::query()->where('company_id', $companyId)
                    ->where('status', $filters['pod_status'])->whereIn('id', $latest)->pluck('invoice_id'));
            }
        }
        if (! empty($filters['route'])) {
            $route = '%'.trim((string) $filters['route']).'%';
            $query->where(function ($query) use ($route): void {
                $query->where('invoices.tr_from_name', 'like', $route)->orWhere('invoices.tr_to_name', 'like', $route)
                    ->orWhereHas('items', fn ($query) => $query->where('tr_from_name', 'like', $route)->orWhere('tr_to_name', 'like', $route));
            });
        }
        if (! empty($filters['trip_id'])) {
            $query->whereIn('invoices.id', JourneyLeg::query()->forCompany($companyId)->active()
                ->where('trip_id', (int) $filters['trip_id'])->pluck('lr_invoice_id'));
        }
        if (! empty($filters['vehicle'])) {
            $query->whereIn('invoices.id', JourneyLeg::query()->forCompany($companyId)->active()
                ->whereHas('trip', fn ($query) => $query->where('vehicle_registration_number', 'like', '%'.$filters['vehicle'].'%'))
                ->pluck('lr_invoice_id'));
        }
        if (! empty($filters['attention_only'])) {
            $this->constrainAttention($query, $companyId);
        }
        if (! empty($filters['search'])) {
            $search = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($query) use ($search): void {
                $query->where('invoices.invoice_number', 'like', $search)
                    ->orWhere('invoices.tr_from_name', 'like', $search)
                    ->orWhere('invoices.tr_to_name', 'like', $search)
                    ->orWhereHas('customer', fn ($query) => $query->where('name', 'like', $search))
                    ->orWhereHas('consigneeCustomer', fn ($query) => $query->where('name', 'like', $search));
            });
        }
        if ($period !== null) {
            $query->whereDate('invoices.invoice_date', '>=', $period->from())
                ->whereDate('invoices.invoice_date', '<=', $period->to());
        }

        $sortField = self::SORT_FIELDS[$filters['orderByField'] ?? ''] ?? null;
        if ($sortField !== null) {
            $query->orderBy($sortField, $filters['orderBy'] ?? 'desc')->orderByDesc('invoices.id');
        } else {
            $query->orderBy('lr_dispatch_entries.stage_changed_at')->orderByDesc('invoices.id');
        }

        $page = $query->paginate(min(200, max(1, (int) ($filters['per_page'] ?? 100))))->withQueryString();
        $lrs = $page->getCollection();
        $cards = $this->cardsForLrs($lrs, $companyId);

        return [
            'cards' => $cards,
            'paginator' => $page,
            'summary' => $this->summary($companyId, $period),
        ];
    }

    public function forTrip(Trip $trip): Collection
    {
        $lrIds = $trip->legs()->pluck('lr_invoice_id')->unique()->values();
        $lrs = Invoice::query()->where('company_id', $trip->company_id)
            ->where('type', Invoice::TYPE_LR_RECEIPT)->whereIn('id', $lrIds)
            ->with(['items', 'customer', 'consigneeCustomer'])->orderBy('invoice_number')->get();

        return $this->cardsForLrs($lrs, (int) $trip->company_id, (int) $trip->id);
    }

    private function cardsForLrs(Collection $lrs, int $companyId, ?int $tripId = null): Collection
    {
        $ids = $lrs->pluck('id');
        $legs = JourneyLeg::query()->forCompany($companyId)->whereIn('lr_invoice_id', $ids)
            ->when($tripId === null, fn ($query) => $query->active())
            ->when($tripId !== null, fn ($query) => $query->where('trip_id', $tripId)->orderByDesc('active')->orderByDesc('leg_sequence'))
            ->with(['trip.selectedDevice', 'trip.lorryReceipt', 'destinationStop'])->get();
        $latestLegs = $tripId === null ? JourneyLeg::query()->forCompany($companyId)->whereIn('lr_invoice_id', $ids)
            ->with(['trip.lorryReceipt'])->orderByDesc('leg_sequence')->orderByDesc('id')->get()->unique('lr_invoice_id')->keyBy('lr_invoice_id') : collect();
        $lorryLinks = LorryReceiptLrLink::query()->forCompany($companyId)->whereIn('lr_invoice_id', $ids)
            ->get(['lr_invoice_id', 'lorry_invoice_id']);
        $allLorryIds = $lorryLinks->pluck('lorry_invoice_id')
            ->merge($legs->pluck('trip.lorry_invoice_id'))
            ->merge($latestLegs->pluck('trip.lorry_invoice_id'))
            ->filter()->unique()->values();
        $lorriesById = Invoice::query()->where('company_id', $companyId)
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)->whereIn('id', $allLorryIds)->get()->keyBy('id');
        $lorriesByLr = $lorryLinks->groupBy('lr_invoice_id')
            ->map(fn (Collection $rows): Collection => $rows->map(fn ($row) => $lorriesById->get($row->lorry_invoice_id))->filter()->values());
        $billIds = $lorriesById->pluck('tr_bill_id')->filter()->unique()->values();
        $maps = [
            'legs' => $legs->unique('lr_invoice_id')->keyBy('lr_invoice_id'),
            'latestLegs' => $latestLegs,
            'lorriesByLr' => $lorriesByLr,
            'billing' => InvoiceItem::query()->where('company_id', $companyId)->whereIn('source_lr_invoice_id', $ids)
                ->whereHas('invoice', fn ($query) => $query->where('type', Invoice::TYPE_INVOICE_RECEIPT))
                ->with('invoice:id,invoice_number,total,due_amount,due_date,status')->get()->groupBy('source_lr_invoice_id'),
            'pods' => LrPodReview::query()->where('company_id', $companyId)->whereIn('invoice_id', $ids)
                ->orderByDesc('id')->get()->unique('invoice_id')->keyBy('invoice_id'),
            'podDownloads' => Media::query()->where('model_type', (new Invoice)->getMorphClass())
                ->whereIn('model_id', $ids)->where('collection_name', LrPodService::COLLECTION)
                ->orderByDesc('id')->get(['id', 'model_id'])->unique('model_id')->keyBy('model_id'),
            'followUps' => LrDispatchFollowup::query()->where('company_id', $companyId)->whereIn('invoice_id', $ids)->get()->keyBy('invoice_id'),
            'bills' => Bill::query()->forCompany($companyId)->whereIn('id', $billIds)->get()->keyBy('id'),
        ];

        return $lrs->map(fn (Invoice $lr): array => $this->cards->make($lr, $maps))->values();
    }

    private function constrainAttention(Builder $query, int $companyId): void
    {
        $activeLeg = fn () => JourneyLeg::query()->forCompany($companyId)->active()
            ->whereColumn('lr_journey_legs.lr_invoice_id', 'invoices.id');
        $billingLine = fn () => InvoiceItem::query()->where('invoice_items.company_id', $companyId)
            ->whereColumn('invoice_items.source_lr_invoice_id', 'invoices.id')
            ->whereHas('invoice', fn ($invoice) => $invoice->where('type', Invoice::TYPE_INVOICE_RECEIPT));
        $latestPods = LrPodReview::query()->selectRaw('MAX(id)')->where('company_id', $companyId)->groupBy('invoice_id');

        $query->where(function ($attention) use ($companyId, $activeLeg, $billingLine, $latestPods): void {
            $attention->where(function ($unassigned) use ($activeLeg): void {
                $unassigned->where(function ($status): void {
                    $status->whereNull('lr_dispatch_entries.status')->orWhere('lr_dispatch_entries.status', 'BOOKED');
                })->whereNotExists($activeLeg());
            })->orWhere(function ($missingLorry) use ($activeLeg): void {
                $missingLorry->whereExists($activeLeg()->whereHas('trip', fn ($trip) => $trip->whereNull('lorry_invoice_id')));
            })->orWhere(function ($missingPod) use ($companyId): void {
                $reviewed = LrPodReview::query()->where('company_id', $companyId)->pluck('invoice_id');
                $missingPod->where('invoices.tr_pod_required', true)->whereNotIn('invoices.id', $reviewed);
            })->orWhereIn('invoices.id', LrPodReview::query()->where('company_id', $companyId)
                ->where('status', 'PENDING')->whereIn('id', $latestPods)->pluck('invoice_id'))
                ->orWhere(function ($unbilled) use ($billingLine): void {
                    $unbilled->where('lr_dispatch_entries.status', 'DELIVERED')->whereNotExists($billingLine());
                })->orWhereExists($billingLine()->whereHas('invoice', fn ($invoice) => $invoice
                ->where('due_amount', '>', 0)->whereNotNull('due_date')->whereDate('due_date', '<', today())))
                ->orWhereExists($activeLeg()->whereHas('trip', fn ($trip) => $trip
                    ->whereHas('lorryReceipt', fn ($lorry) => $lorry->whereHas('challanBill', fn ($bill) => $bill->where('due_amount', '>', 0)))))
                ->orWhereIn('lr_dispatch_entries.status', ['AWAITING_TRANSFER', 'UNDELIVERED', 'RETURNED', 'CANCELLED']);
        });
    }

    private function constrainBoardStatus(Builder $query, int $companyId, string $status): void
    {
        $receiptLines = fn () => InvoiceItem::query()->where('invoice_items.company_id', $companyId)
            ->whereColumn('invoice_items.source_lr_invoice_id', 'invoices.id')
            ->whereHas('invoice', fn ($invoice) => $invoice->where('type', Invoice::TYPE_INVOICE_RECEIPT));
        $unpaidReceiptLines = fn () => $receiptLines()
            ->whereHas('invoice', fn ($invoice) => $invoice->where('type', Invoice::TYPE_INVOICE_RECEIPT)->where('due_amount', '>', 0));

        $linkedLorries = fn () => DB::table('invoices as lorries')
            ->selectRaw('1')
            ->where('lorries.company_id', $companyId)
            ->where('lorries.type', Invoice::TYPE_LORRY_RECEIPT)
            ->where(function ($linked): void {
                $linked->whereExists(function ($link): void {
                    $link->selectRaw('1')
                        ->from('lorry_receipt_lr_links')
                        ->whereColumn('lorry_receipt_lr_links.lr_invoice_id', 'invoices.id')
                        ->whereColumn('lorry_receipt_lr_links.lorry_invoice_id', 'lorries.id');
                })->orWhereExists(function ($tripLink): void {
                    $tripLink->selectRaw('1')
                        ->from('lr_journey_legs')
                        ->join('lr_trips', 'lr_trips.id', '=', 'lr_journey_legs.trip_id')
                        ->whereColumn('lr_journey_legs.lr_invoice_id', 'invoices.id')
                        ->whereColumn('lr_trips.lorry_invoice_id', 'lorries.id');
                });
            });

        $unpaidLorries = fn () => $linkedLorries()
            ->leftJoin('bills as lorry_bills', 'lorry_bills.id', '=', 'lorries.tr_bill_id')
            ->where(function ($unpaid): void {
                $unpaid->where('lorry_bills.due_amount', '>', 0)
                    ->orWhere(function ($unbilledLorry): void {
                        $unbilledLorry->whereNull('lorries.tr_bill_id')
                            ->whereRaw('(COALESCE(lorries.tr_net_amount_payable, 0) > (COALESCE(lorries.tr_advance_amount, 0) + COALESCE(lorries.tr_final_amount_paid, 0)) OR COALESCE(lorries.tr_lorry_hire_amount, 0) > (COALESCE(lorries.tr_advance_amount, 0) + COALESCE(lorries.tr_final_amount_paid, 0)))');
                    });
            });

        $paidAdvanceLorries = fn () => $linkedLorries()
            ->leftJoin('bills as lorry_bills', 'lorry_bills.id', '=', 'lorries.tr_bill_id')
            ->where(function ($paid): void {
                $paid->where('lorries.tr_advance_amount', '>', 0)
                    ->orWhere('lorries.tr_final_amount_paid', '>', 0)
                    ->orWhereColumn('lorry_bills.due_amount', '<', 'lorry_bills.total');
            });

        if ($status === 'SETTLED') {
            $query->whereExists($receiptLines())
                ->whereNotExists($unpaidReceiptLines())
                ->whereNotExists($unpaidLorries());

            return;
        }

        if ($status === 'DELIVERED') {
            $query->where(function ($notSettled) use ($receiptLines, $unpaidReceiptLines, $unpaidLorries): void {
                $notSettled->whereNotExists($receiptLines())
                    ->orWhereExists($unpaidReceiptLines())
                    ->orWhereExists($unpaidLorries());
            })->where(function ($delivered) use ($receiptLines): void {
                $delivered->whereExists($receiptLines())
                    ->orWhere('lr_dispatch_entries.status', 'DELIVERED');
            });

            return;
        }

        $query->whereNotExists($receiptLines())
            ->where(function ($notDelivered): void {
                $notDelivered->whereNull('lr_dispatch_entries.status')
                    ->orWhere('lr_dispatch_entries.status', '!=', 'DELIVERED');
            });

        if ($status === 'IN_TRANSIT') {
            $query->where(function ($inTransit) use ($paidAdvanceLorries): void {
                $inTransit->whereExists($paidAdvanceLorries())
                    ->orWhere('lr_dispatch_entries.status', 'IN_TRANSIT');
            });

            return;
        }

        $query->where(function ($booked): void {
            $booked->whereNull('lr_dispatch_entries.status')
                ->orWhereNotIn('lr_dispatch_entries.status', ['IN_TRANSIT', 'DELIVERED']);
        })->whereNotExists($paidAdvanceLorries());
    }

    /** @return array<string, int> */
    private function summary(int $companyId, ?ReportingPeriod $period): array
    {
        $dispatch = LrDispatchEntry::query()->where('lr_dispatch_entries.company_id', $companyId)
            ->join('invoices', 'invoices.id', '=', 'lr_dispatch_entries.invoice_id')
            ->where('invoices.company_id', $companyId)->where('invoices.type', Invoice::TYPE_LR_RECEIPT);
        $pods = LrPodReview::query()->where('lr_pod_reviews.company_id', $companyId)
            ->join('invoices', 'invoices.id', '=', 'lr_pod_reviews.invoice_id')
            ->where('invoices.company_id', $companyId)->where('invoices.type', Invoice::TYPE_LR_RECEIPT);
        $this->constrainPeriod($dispatch, $period);
        $this->constrainPeriod($pods, $period);

        return [
            'open' => (clone $dispatch)->whereNotIn('lr_dispatch_entries.status', ['SETTLED'])->count(),
            'unassigned' => (clone $dispatch)->where('lr_dispatch_entries.status', 'BOOKED')->count(),
            'in_transit' => (clone $dispatch)->where('lr_dispatch_entries.status', 'IN_TRANSIT')->count(),
            'awaiting_transfer' => (clone $dispatch)->where('lr_dispatch_entries.status', 'AWAITING_TRANSFER')->count(),
            'pod_due' => $pods->whereIn('lr_pod_reviews.status', ['PENDING', 'REJECTED'])->count(),
        ];
    }

    private function constrainPeriod(Builder $query, ?ReportingPeriod $period): void
    {
        if ($period !== null) {
            $query->whereDate('invoices.invoice_date', '>=', $period->from())
                ->whereDate('invoices.invoice_date', '<=', $period->to());
        }
    }
}
