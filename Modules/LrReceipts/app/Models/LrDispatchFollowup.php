<?php

namespace Modules\LrReceipts\Models;

use Illuminate\Database\Eloquent\Model;

class LrDispatchFollowup extends Model
{
    protected $table = 'lr_dispatch_followups';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'resolved_at' => 'datetime',
        ];
    }
}
