<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Hisabkitab feature
return new class extends Migration
{
    public function up(): void
    {
        // The two "Less" deduction columns the challan PDF subtracts from the
        // grand total (IV and V) before it prints the Net Amount Payable. The
        // legacy module shipped them as TEXT, so a legacy install only needs
        // them widened; a fresh install gets them created.
        foreach (['tr_less_advance_other_branch_amount', 'tr_less_deduction_claims_amount'] as $column) {
            if (! Schema::hasColumn('invoices', $column)) {
                Schema::table('invoices', function (Blueprint $table) use ($column): void {
                    $table->bigInteger($column)->nullable();
                });
            } elseif (DB::getDriverName() !== 'sqlite') {
                Schema::table('invoices', function (Blueprint $table) use ($column): void {
                    $table->bigInteger($column)->nullable()->change();
                });
            }
        }

        // Links the challan keeps to the supplier payments the bill sync
        // records, so re-syncing an edited challan updates the same payment
        // instead of recording a second one.
        foreach (['tr_advance_supplier_payment_id', 'tr_final_supplier_payment_id'] as $column) {
            if (! Schema::hasColumn('invoices', $column)) {
                Schema::table('invoices', function (Blueprint $table) use ($column): void {
                    $table->unsignedBigInteger($column)->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (
            [
                'tr_advance_supplier_payment_id',
                'tr_final_supplier_payment_id',
                'tr_less_advance_other_branch_amount',
                'tr_less_deduction_claims_amount',
            ] as $column
        ) {
            if (Schema::hasColumn('invoices', $column)) {
                Schema::table('invoices', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
