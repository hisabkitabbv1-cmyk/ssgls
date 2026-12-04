<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Hisabkitabb feature v1 changes
//
// Reconciles a legacy database. Receipts written by the old system are
// type=INVOICE rows discriminated by template_name; v1 keys every
// behaviour off the `type` column. Each legacy receipt is therefore
// stamped with its document type, and the consignee reference is carried
// from the old tr_consignee_customer_id column into the new
// consignee_customer_id column. On a fresh database this is a no-op.
return new class extends Migration
{
    public function up(): void
    {
        $types = [
            'lr_receipt' => 'LR_RECEIPT',
            'lorry_receipt' => 'LORRY_RECEIPT',
            'invoice_receipt' => 'INVOICE_RECEIPT',
        ];

        foreach ($types as $template => $type) {
            DB::table('invoices')
                ->where('template_name', $template)
                ->where('type', 'INVOICE')
                ->update(['type' => $type]);
        }

        if (Schema::hasColumn('invoices', 'consignee_customer_id')
            && Schema::hasColumn('invoices', 'tr_consignee_customer_id')) {
            DB::statement(
                'UPDATE invoices SET consignee_customer_id = tr_consignee_customer_id '
                .'WHERE consignee_customer_id IS NULL AND tr_consignee_customer_id IS NOT NULL'
            );
        }
    }

    public function down(): void
    {
        DB::table('invoices')
            ->whereIn('type', ['LR_RECEIPT', 'LORRY_RECEIPT', 'INVOICE_RECEIPT'])
            ->update(['type' => 'INVOICE']);
    }
};
