<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * HisabKitab feature — an LR receipt is a consignment record whose freight
     * is billed on an invoice receipt, and no payment can be applied to it. Any
     * amount due it carries would never clear, so it is zeroed. Payments are
     * never allocated to LR receipts, so nothing is lost by this.
     */
    public function up(): void
    {
        DB::table('invoices')
            ->where('type', 'LR_RECEIPT')
            ->where(fn ($query) => $query->where('due_amount', '!=', 0)->orWhere('base_due_amount', '!=', 0))
            ->update(['due_amount' => 0, 'base_due_amount' => 0]);
    }

    public function down(): void
    {
        // The amounts due were derived from the totals and cannot be restored
        // without guessing which LR receipts had been settled by hand.
    }
};
