<?php

namespace Modules\LrReceipts\Models;

use Illuminate\Database\Eloquent\Model;

// Hisabkitabb v1 — where one LR receipt stands on the dispatch board.
class LrDispatchEntry extends Model
{
    protected $table = 'lr_dispatch_entries';

    protected $guarded = ['id'];
}
