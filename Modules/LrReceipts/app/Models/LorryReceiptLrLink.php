<?php

namespace Modules\LrReceipts\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One LR receipt carried by a lorry receipt. The lorry receipt keeps the
 * readable list of LR numbers in its own text column; this row is what the
 * links are checked and reported from.
 */
class LorryReceiptLrLink extends Model
{
    protected $table = 'lorry_receipt_lr_links';

    protected $guarded = ['id'];

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where($this->qualifyColumn('company_id'), $companyId);
    }
}
