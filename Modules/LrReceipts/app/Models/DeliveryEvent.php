<?php

namespace Modules\LrReceipts\Models;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryEvent extends Model
{
    public const DELIVERED = 'DELIVERED';

    public const UNDELIVERED = 'UNDELIVERED';

    public const RETURNED = 'RETURNED';

    public const CANCELLED = 'CANCELLED';

    public const OUTCOMES = [self::DELIVERED, self::UNDELIVERED, self::RETURNED, self::CANCELLED];

    protected $table = 'lr_delivery_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'follow_up_due_at' => 'datetime'];
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where($this->qualifyColumn('company_id'), $companyId);
    }

    public function lr(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'lr_invoice_id');
    }

    public function leg(): BelongsTo
    {
        return $this->belongsTo(JourneyLeg::class, 'journey_leg_id');
    }

    public function stop(): BelongsTo
    {
        return $this->belongsTo(TripStop::class, 'trip_stop_id');
    }
}
