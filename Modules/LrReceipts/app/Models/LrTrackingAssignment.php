<?php

namespace Modules\LrReceipts\Models;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LrTrackingAssignment extends Model
{
    protected $table = 'lr_tracking_assignments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where($this->qualifyColumn('company_id'), $companyId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull($this->qualifyColumn('ended_at'));
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(LrTrackingDevice::class, 'device_id');
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    public function lorry(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'lorry_invoice_id');
    }
}
