<?php

namespace Modules\LrReceipts\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vehicle extends Model
{
    public const STATUS_ACTIVE = 'ACTIVE';

    public const STATUS_INACTIVE = 'INACTIVE';

    protected $table = 'lr_vehicles';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['capacity' => 'decimal:2'];
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where($this->qualifyColumn('company_id'), $companyId);
    }

    public function ownerProfile(): BelongsTo
    {
        return $this->belongsTo(LorryPartyProfile::class, 'owner_profile_id');
    }
}
