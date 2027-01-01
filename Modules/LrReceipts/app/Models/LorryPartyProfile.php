<?php

namespace Modules\LrReceipts\Models;

use App\Domains\Contacts\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LorryPartyProfile extends Model
{
    public const DRIVER = 'DRIVER';

    public const OWNER = 'OWNER';

    protected $table = 'tr_lorry_party_profiles';

    protected $guarded = ['id'];

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where($this->qualifyColumn('company_id'), $companyId);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
