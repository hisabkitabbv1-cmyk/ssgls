<?php

namespace Modules\LrReceipts\Models;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JourneyLeg extends Model
{
    public const ASSIGNED = 'ASSIGNED';

    public const IN_TRANSIT = 'IN_TRANSIT';

    public const AWAITING_TRANSFER = 'AWAITING_TRANSFER';

    public const DELIVERED = 'DELIVERED';

    public const UNDELIVERED = 'UNDELIVERED';

    public const RETURNED = 'RETURNED';

    public const CANCELLED = 'CANCELLED';

    public const TRANSFERRED = 'TRANSFERRED';

    protected $table = 'lr_journey_legs';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'assigned_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where($this->qualifyColumn('company_id'), $companyId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('active'), true);
    }

    public function lr(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'lr_invoice_id');
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    public function destinationStop(): BelongsTo
    {
        return $this->belongsTo(TripStop::class, 'destination_stop_id');
    }

    public function deliveryEvents(): HasMany
    {
        return $this->hasMany(DeliveryEvent::class, 'journey_leg_id');
    }
}
