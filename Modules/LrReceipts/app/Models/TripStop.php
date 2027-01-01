<?php

namespace Modules\LrReceipts\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TripStop extends Model
{
    public const DELIVERY = 'DELIVERY';

    public const TRANSFER = 'TRANSFER';

    public const PENDING = 'PENDING';

    public const ARRIVED = 'ARRIVED';

    public const COMPLETED = 'COMPLETED';

    protected $table = 'lr_trip_stops';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'planned_arrival_at' => 'datetime',
            'arrived_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where($this->qualifyColumn('company_id'), $companyId);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    public function legs(): HasMany
    {
        return $this->hasMany(JourneyLeg::class, 'destination_stop_id');
    }

    public function deliveryEvents(): HasMany
    {
        return $this->hasMany(DeliveryEvent::class, 'trip_stop_id');
    }
}
