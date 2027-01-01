<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\LrReceipts\Models\JourneyLeg;

class EligibleLrQuery
{
    public const SORT_FIELDS = [
        'number' => 'invoices.invoice_number',
        'truck_no' => 'invoices.tr_truck_no',
    ];

    public function paginate(int $companyId, array $filters): LengthAwarePaginator
    {
        $busy = JourneyLeg::query()->forCompany($companyId)->active()->pluck('lr_invoice_id');
        $query = Invoice::query()->where('invoices.company_id', $companyId)
            ->where('type', Invoice::TYPE_LR_RECEIPT)
            ->with(['items', 'customer', 'consigneeCustomer'])
            ->leftJoin('lr_dispatch_entries', 'invoices.id', '=', 'lr_dispatch_entries.invoice_id')
            ->where(function ($query): void {
                $query->whereNull('lr_dispatch_entries.status')
                    ->orWhereIn('lr_dispatch_entries.status', ['BOOKED', 'IN_TRANSIT', 'AWAITING_TRANSFER']);
            })
            ->whereNotIn('invoices.id', $busy)
            ->select('invoices.*');

        if (! empty($filters['lr_id'])) {
            $query->where('invoices.id', (int) $filters['lr_id']);
        }
        if (! empty($filters['customer_id'])) {
            $query->where('invoices.customer_id', (int) $filters['customer_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('lr_dispatch_entries.status', $filters['status']);
        }
        if (! empty($filters['from_date'])) {
            $query->whereDate('invoices.invoice_date', '>=', $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $query->whereDate('invoices.invoice_date', '<=', $filters['to_date']);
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

        $sortField = self::SORT_FIELDS[$filters['orderByField'] ?? ''] ?? null;
        if ($sortField !== null) {
            $query->orderBy($sortField, $filters['orderBy'] ?? 'desc')->orderByDesc('invoices.id');
        } else {
            $query->orderByDesc('invoices.invoice_date')->orderByDesc('invoices.id');
        }

        return $query->paginate(min(100, max(1, (int) ($filters['per_page'] ?? 50))))->withQueryString();
    }
}
