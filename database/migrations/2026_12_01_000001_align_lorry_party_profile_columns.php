<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// HisabKitab feature — bring tr_lorry_party_profiles up to the shape the
// challan form and the party-profile endpoints write. Installs that ran the
// original create (or were hand-built) miss profile columns the live schema
// carries; every one is added only when absent.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tr_lorry_party_profiles')) {
            return;
        }

        $columns = [
            'code' => fn (Blueprint $table) => $table->string('code')->nullable(),
            'alternate_phone' => fn (Blueprint $table) => $table->string('alternate_phone')->nullable(),
            'pan_number' => fn (Blueprint $table) => $table->string('pan_number')->nullable(),
            'gstin' => fn (Blueprint $table) => $table->string('gstin')->nullable(),
            'bank_name' => fn (Blueprint $table) => $table->string('bank_name')->nullable(),
            'bank_account_holder_name' => fn (Blueprint $table) => $table->string('bank_account_holder_name')->nullable(),
            'bank_account_no' => fn (Blueprint $table) => $table->string('bank_account_no')->nullable(),
            'ifsc_code' => fn (Blueprint $table) => $table->string('ifsc_code')->nullable(),
            'upi_id' => fn (Blueprint $table) => $table->string('upi_id')->nullable(),
            'licence_no' => fn (Blueprint $table) => $table->string('licence_no')->nullable(),
            'licence_date' => fn (Blueprint $table) => $table->string('licence_date')->nullable(),
            'licence_issued_by' => fn (Blueprint $table) => $table->string('licence_issued_by')->nullable(),
            'rto_address' => fn (Blueprint $table) => $table->string('rto_address')->nullable(),
            'valid_up_to' => fn (Blueprint $table) => $table->string('valid_up_to')->nullable(),
            'place' => fn (Blueprint $table) => $table->string('place')->nullable(),
            'destination_broker_name' => fn (Blueprint $table) => $table->string('destination_broker_name')->nullable(),
            'destination_broker_address' => fn (Blueprint $table) => $table->text('destination_broker_address')->nullable(),
            'status' => fn (Blueprint $table) => $table->string('status')->nullable(),
            'notes' => fn (Blueprint $table) => $table->text('notes')->nullable(),
            'advice_no' => fn (Blueprint $table) => $table->string('advice_no')->nullable(),
            'advice_date' => fn (Blueprint $table) => $table->string('advice_date')->nullable(),
        ];

        $missing = collect($columns)
            ->keys()
            ->filter(fn (string $column) => ! Schema::hasColumn('tr_lorry_party_profiles', $column));

        if ($missing->isEmpty()) {
            return;
        }

        Schema::table('tr_lorry_party_profiles', function (Blueprint $table) use ($missing, $columns): void {
            foreach ($missing as $column) {
                $columns[$column]($table);
            }
        });
    }

    public function down(): void
    {
        // Guarded alignment: nothing to roll back without dropping data.
    }
};
