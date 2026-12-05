<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Links receipts to the LR receipts they bill or carry, by record id.
//
// An invoice receipt line stores the LR receipt it bills in
// `source_lr_invoice_id`. A lorry receipt lists the LR receipts it carries in
// `lorry_receipt_lr_links`, one row per LR. Both are additive and nullable, so
// existing receipts are unchanged; their typed LR numbers stay as text.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('invoice_items', 'source_lr_invoice_id')) {
            Schema::table('invoice_items', function (Blueprint $table): void {
                $table->unsignedInteger('source_lr_invoice_id')->nullable()->index();
            });
        }

        if (! Schema::hasTable('lorry_receipt_lr_links')) {
            Schema::create('lorry_receipt_lr_links', function (Blueprint $table): void {
                $table->id();
                $table->unsignedInteger('company_id')->index();
                $table->unsignedInteger('lorry_invoice_id')->index();
                $table->unsignedInteger('lr_invoice_id')->index();
                $table->timestamps();

                $table->unique(['lorry_invoice_id', 'lr_invoice_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lorry_receipt_lr_links');

        if (Schema::hasColumn('invoice_items', 'source_lr_invoice_id')) {
            Schema::table('invoice_items', function (Blueprint $table): void {
                $table->dropIndex(['source_lr_invoice_id']);
                $table->dropColumn('source_lr_invoice_id');
            });
        }
    }
};
