<?php

namespace Modules\LrReceipts\Models;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    public const PLANNED = 'PLANNED';

    public const DISPATCHED = 'DISPATCHED';

    public const COMPLETED = 'COMPLETED';

    public const CANCELLED = 'CANCELLED';

    protected $table = 'lr_trips';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'planned_dispatch_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where($this->qualifyColumn('company_id'), $companyId);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function driverProfile(): BelongsTo
    {
        return $this->belongsTo(LorryPartyProfile::class, 'driver_profile_id');
    }

    public function selectedDevice(): BelongsTo
    {
        return $this->belongsTo(LrTrackingDevice::class, 'selected_device_id');
    }

    public function lorryReceipt(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'lorry_invoice_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(TripStop::class, 'trip_id')->orderBy('sequence');
    }

    public function legs(): HasMany
    {
        return $this->hasMany(JourneyLeg::class, 'trip_id')->orderBy('leg_sequence');
    }

    public function activeLegs(): HasMany
    {
        return $this->legs()->where('active', true);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(TripExpense::class, 'trip_id');
    }

    public function trackingAssignments(): HasMany
    {
        return $this->hasMany(LrTrackingAssignment::class, 'trip_id');
    }
}
