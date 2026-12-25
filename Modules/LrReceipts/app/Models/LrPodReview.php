<?php

namespace Modules\LrReceipts\Models;

use Illuminate\Database\Eloquent\Model;

class LrPodReview extends Model
{
    public const STATUS_PENDING = 'PENDING';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_REJECTED = 'REJECTED';

    public const SOURCE_STAFF = 'STAFF';

    public const SOURCE_CUSTOMER = 'CUSTOMER';

    public const SOURCE_LEGACY = 'LEGACY';

    protected $table = 'lr_pod_reviews';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }
}
