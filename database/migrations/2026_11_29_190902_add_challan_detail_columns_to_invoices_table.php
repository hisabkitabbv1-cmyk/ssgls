<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Hisabkitabb feature v1 changes
//
// Gives a fresh install the challan (lorry receipt) detail columns the
// legacy system's database already carried: the trip and vehicle details,
// the party auto-fill targets (owner, driver, broker), and the hire
// settlement figures. Idempotent, so upgraded databases are untouched.
return new class extends Migration
{
    private array $textColumns = [
        'tr_paid_to',
        'tr_final_paid_to',
        'tr_body_type',
        'tr_make',
        'tr_vehicle_model',
        'tr_colour',
        'tr_chasis_no',
        'tr_engine_no',
        'tr_loaded_by',
        'tr_final_balance_paid_at',
        'tr_owner_name',
        'tr_owner_phone',
        'tr_owner_address',
        'tr_owner_bank_account_no',
        'tr_owner_pan_no',
        'tr_driver_name',
        'tr_driver_phone',
        'tr_driver_address',
        'tr_driver_licence_no',
        'tr_driver_licence_date',
        'tr_driver_rto_address',
        'tr_driver_valid_up_to',
        'tr_driver_bank_account_no',
        'tr_broker_name',
        'tr_broker_phone',
        'tr_broker_address',
        'tr_broker_pan_no',
        'tr_broker_bank_account_no',
        'tr_advice_date',
    ];

    private array $integerColumns = [
        'tr_balance_amount',
        'tr_owner_profile_id',
        'tr_driver_profile_id',
        'tr_broker_profile_id',
    ];

    public function up(): void
    {
        if (Schema::hasTable('invoices')) {
            foreach ($this->textColumns as $column) {
                if (! Schema::hasColumn('invoices', $column)) {
                    Schema::table('invoices', function (Blueprint $table) use ($column): void {
                        $table->text($column)->nullable();
                    });
                }
            }

            foreach ($this->integerColumns as $column) {
                if (! Schema::hasColumn('invoices', $column)) {
                    Schema::table('invoices', function (Blueprint $table) use ($column): void {
                        $table->bigInteger($column)->nullable();
                    });
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoices')) {
            foreach (array_merge($this->textColumns, $this->integerColumns) as $column) {
                if (Schema::hasColumn('invoices', $column)) {
                    Schema::table('invoices', function (Blueprint $table) use ($column): void {
                        $table->dropColumn($column);
                    });
                }
            }
        }
    }
};
