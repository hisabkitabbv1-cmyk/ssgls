<?php

namespace Modules\LrReceipts\Models;

use Illuminate\Database\Eloquent\Model;

// Hisabkitabb v1 — one stage change of an LR receipt on the dispatch board.
class LrDispatchEvent extends Model
{
    protected $table = 'lr_dispatch_events';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }
}
