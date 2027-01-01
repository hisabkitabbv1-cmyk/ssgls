<?php

namespace Modules\LrReceipts\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LrTrackingDevice extends Model
{
    public const STATUS_ACTIVE = 'ACTIVE';

    public const STATUS_DISABLED = 'DISABLED';

    protected $table = 'lr_tracking_devices';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'traccar_device_id' => 'integer',
            'last_position_at' => 'datetime',
        ];
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where($this->qualifyColumn('company_id'), $companyId);
    }

    public function driverProfile(): BelongsTo
    {
        return $this->belongsTo(LorryPartyProfile::class, 'driver_profile_id');
    }
}
