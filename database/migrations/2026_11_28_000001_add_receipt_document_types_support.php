<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Hisabkitabb feature v1 changes
//
// Adds the three transport receipt document kinds (Invoice Receipt, LR
// Receipt, Lorry Receipt) as values of the existing `type` discriminator on
// the invoices table, plus their typed, nullable field columns. Existing
// invoices are untouched: every column is nullable and only read by the
// document type it belongs to. Each column is added only when the table
// does not carry it yet, so the migration also runs against a database
// upgraded from the legacy system, whose invoices table already holds
// most of the tr_* columns.
return new class extends Migration
{
    public function up(): void
    {
        $this->addMissing('invoices', $this->invoiceColumns());
    }

    public function down(): void
    {
        $this->dropPresent('invoices', array_keys($this->invoiceColumns()));
    }

    /**
     * Add each column the table does not carry yet.
     *
     * @param  array<string, callable>  $columns
     */
    private function addMissing(string $table, array $columns): void
    {
        foreach ($columns as $name => $definition) {
            if (Schema::hasColumn($table, $name)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($definition): void {
                $definition($blueprint);
            });
        }
    }

    /**
     * Drop only the columns of the set the table actually carries.
     *
     * @param  list<string>  $names
     */
    private function dropPresent(string $table, array $names): void
    {
        $present = array_values(array_filter(
            $names,
            fn (string $name): bool => Schema::hasColumn($table, $name),
        ));

        if ($present !== []) {
            Schema::table($table, function (Blueprint $blueprint) use ($present): void {
                $blueprint->dropColumn($present);
            });
        }
    }

    /**
     * @return array<string, callable>
     */
    private function invoiceColumns(): array
    {
        return [
            // Shared party reference (LR Receipt / Invoice Receipt).
            'consignee_customer_id' => fn (Blueprint $t) => $t->unsignedBigInteger('consignee_customer_id')->nullable()->index(),

            // LR Receipt fields.
            'tr_from_name' => fn (Blueprint $t) => $t->string('tr_from_name')->nullable(),
            'tr_to_name' => fn (Blueprint $t) => $t->string('tr_to_name')->nullable(),
            'tr_truck_no' => fn (Blueprint $t) => $t->string('tr_truck_no')->nullable(),
            'tr_mode_of_payment' => fn (Blueprint $t) => $t->string('tr_mode_of_payment')->nullable(),
            'tr_gst_payable_by' => fn (Blueprint $t) => $t->string('tr_gst_payable_by')->nullable(),
            'tr_description_goods' => fn (Blueprint $t) => $t->string('tr_description_goods')->nullable(),
            'tr_hsn_code' => fn (Blueprint $t) => $t->string('tr_hsn_code')->nullable(),
            'tr_eway_bill_no' => fn (Blueprint $t) => $t->string('tr_eway_bill_no')->nullable(),
            'tr_party_invoice_no' => fn (Blueprint $t) => $t->string('tr_party_invoice_no')->nullable(),
            'tr_no_of_articles' => fn (Blueprint $t) => $t->string('tr_no_of_articles')->nullable(),
            'tr_packing' => fn (Blueprint $t) => $t->string('tr_packing')->nullable(),
            'tr_delivery_at' => fn (Blueprint $t) => $t->string('tr_delivery_at')->nullable(),
            'tr_actual_weight' => fn (Blueprint $t) => $t->string('tr_actual_weight')->nullable(),
            'tr_charged_weight' => fn (Blueprint $t) => $t->string('tr_charged_weight')->nullable(),
            'tr_goods_value' => fn (Blueprint $t) => $t->bigInteger('tr_goods_value')->nullable(),
            'tr_pod_required' => fn (Blueprint $t) => $t->boolean('tr_pod_required')->default(false)->nullable(),
            'tr_basic_freight' => fn (Blueprint $t) => $t->bigInteger('tr_basic_freight')->nullable(),
            'tr_hamali' => fn (Blueprint $t) => $t->bigInteger('tr_hamali')->nullable(),
            'tr_local_collection' => fn (Blueprint $t) => $t->bigInteger('tr_local_collection')->nullable(),
            'tr_door_delivery' => fn (Blueprint $t) => $t->bigInteger('tr_door_delivery')->nullable(),
            'tr_docket_charge' => fn (Blueprint $t) => $t->bigInteger('tr_docket_charge')->nullable(),
            'tr_other_charge' => fn (Blueprint $t) => $t->bigInteger('tr_other_charge')->nullable(),
            'tr_net_amount' => fn (Blueprint $t) => $t->bigInteger('tr_net_amount')->nullable(),

            // Lorry Receipt (challan) fields.
            'tr_bill_id' => fn (Blueprint $t) => $t->unsignedBigInteger('tr_bill_id')->nullable()->index(),
            'tr_lorry_no' => fn (Blueprint $t) => $t->string('tr_lorry_no')->nullable(),
            'tr_no_of_pages' => fn (Blueprint $t) => $t->string('tr_no_of_pages')->nullable(),
            'tr_no_of_packages' => fn (Blueprint $t) => $t->string('tr_no_of_packages')->nullable(),
            'tr_regd_at' => fn (Blueprint $t) => $t->string('tr_regd_at')->nullable(),
            'tr_received_no_bilties' => fn (Blueprint $t) => $t->string('tr_received_no_bilties', 255)->nullable(),
            'tr_lorry_hire_amount' => fn (Blueprint $t) => $t->bigInteger('tr_lorry_hire_amount')->nullable(),
            'tr_other_charges_amount' => fn (Blueprint $t) => $t->bigInteger('tr_other_charges_amount')->nullable(),
            'tr_detention_amount' => fn (Blueprint $t) => $t->bigInteger('tr_detention_amount')->nullable(),
            'tr_extra_hire_amount' => fn (Blueprint $t) => $t->bigInteger('tr_extra_hire_amount')->nullable(),
            'tr_final_other_amount' => fn (Blueprint $t) => $t->bigInteger('tr_final_other_amount')->nullable(),
            'tr_net_amount_payable' => fn (Blueprint $t) => $t->bigInteger('tr_net_amount_payable')->nullable(),
            'tr_final_amount_paid' => fn (Blueprint $t) => $t->bigInteger('tr_final_amount_paid')->nullable(),
            'tr_advance_amount' => fn (Blueprint $t) => $t->bigInteger('tr_advance_amount')->nullable(),
            'tr_advance_on' => fn (Blueprint $t) => $t->date('tr_advance_on')->nullable(),
            'tr_advance_cash_cheque_no' => fn (Blueprint $t) => $t->string('tr_advance_cash_cheque_no')->nullable(),
            'tr_advance_bank' => fn (Blueprint $t) => $t->string('tr_advance_bank')->nullable(),
            'tr_advance_payment_method_id' => fn (Blueprint $t) => $t->unsignedBigInteger('tr_advance_payment_method_id')->nullable(),
            'tr_final_cash_cheque_no' => fn (Blueprint $t) => $t->string('tr_final_cash_cheque_no')->nullable(),
            'tr_final_bank' => fn (Blueprint $t) => $t->string('tr_final_bank')->nullable(),
            'tr_final_balance_on' => fn (Blueprint $t) => $t->date('tr_final_balance_on')->nullable(),
            'tr_balance_payable_at' => fn (Blueprint $t) => $t->string('tr_balance_payable_at')->nullable(),
        ];
    }
};
