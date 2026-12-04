<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Hisabkitabb feature v1 changes
//
// Receipt line fields on invoice_items (the consignment rows of an Invoice
// Receipt / LR Receipt), and the lorry party master table a Lorry Receipt
// (challan) references: one profile carries the owner/driver/broker and
// vehicle details many challans share. Both parts are guarded, so the
// migration also runs against a legacy database that already carries them.
return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'tr_consignment_number' => fn (Blueprint $t) => $t->string('tr_consignment_number')->nullable()->index(),
            'tr_consignment_date' => fn (Blueprint $t) => $t->string('tr_consignment_date')->nullable(),
            'tr_pkg_weight' => fn (Blueprint $t) => $t->string('tr_pkg_weight')->nullable(),
            'tr_rate' => fn (Blueprint $t) => $t->string('tr_rate')->nullable(),
            'tr_lr_charge' => fn (Blueprint $t) => $t->bigInteger('tr_lr_charge')->nullable(),
            'tr_dd_charge' => fn (Blueprint $t) => $t->bigInteger('tr_dd_charge')->nullable(),
            'tr_other_charge' => fn (Blueprint $t) => $t->bigInteger('tr_other_charge')->nullable(),
            'tr_party_inv_no' => fn (Blueprint $t) => $t->string('tr_party_inv_no')->nullable(),
            'tr_from_name' => fn (Blueprint $t) => $t->string('tr_from_name')->nullable(),
            'tr_to_name' => fn (Blueprint $t) => $t->string('tr_to_name')->nullable(),
            'tr_truck_no' => fn (Blueprint $t) => $t->string('tr_truck_no')->nullable(),
        ];

        foreach ($columns as $name => $definition) {
            if (Schema::hasColumn('invoice_items', $name)) {
                continue;
            }

            Schema::table('invoice_items', function (Blueprint $blueprint) use ($definition): void {
                $definition($blueprint);
            });
        }

        if (! Schema::hasTable('tr_lorry_party_profiles')) {
            Schema::create('tr_lorry_party_profiles', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('company_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->unsignedBigInteger('supplier_id')->nullable()->index();
                $table->string('type', 32)->nullable();
                $table->string('code')->nullable();
                $table->string('name')->nullable();
                $table->string('phone')->nullable();
                $table->string('alternate_phone')->nullable();
                $table->text('address')->nullable();
                $table->string('pan_number')->nullable();
                $table->string('gstin')->nullable();
                $table->string('bank_name')->nullable();
                $table->string('bank_account_holder_name')->nullable();
                $table->string('bank_account_no')->nullable();
                $table->string('ifsc_code')->nullable();
                $table->string('upi_id')->nullable();
                $table->string('licence_no')->nullable();
                $table->string('licence_date')->nullable();
                $table->string('licence_issued_by')->nullable();
                $table->string('rto_address')->nullable();
                $table->string('valid_up_to')->nullable();
                $table->string('place')->nullable();
                $table->string('destination_broker_name')->nullable();
                $table->text('destination_broker_address')->nullable();
                $table->string('status')->nullable();
                $table->text('notes')->nullable();
                $table->string('advice_no')->nullable();
                $table->string('advice_date')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $present = [];

        foreach ([
            'tr_consignment_number', 'tr_consignment_date', 'tr_pkg_weight',
            'tr_rate', 'tr_lr_charge', 'tr_dd_charge', 'tr_other_charge',
            'tr_party_inv_no', 'tr_from_name', 'tr_to_name', 'tr_truck_no',
        ] as $name) {
            if (Schema::hasColumn('invoice_items', $name)) {
                $present[] = $name;
            }
        }

        if ($present !== []) {
            Schema::table('invoice_items', function (Blueprint $table) use ($present): void {
                $table->dropColumn($present);
            });
        }

        Schema::dropIfExists('tr_lorry_party_profiles');
    }
};
