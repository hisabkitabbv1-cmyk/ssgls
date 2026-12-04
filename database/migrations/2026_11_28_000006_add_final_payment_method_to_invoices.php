<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// HisabKitab feature
return new class extends Migration
{
    public function up(): void
    {
        // The challan's final-settlement payment method, the mirror of the
        // advance method beside it. It once lived in the legacy module with
        // no data; it comes back so the receipt can name the mode of the
        // final payment the way it names the advance's.
        if (! Schema::hasColumn('invoices', 'tr_final_payment_method_id')) {
            Schema::table('invoices', function (Blueprint $table): void {
                $table->unsignedBigInteger('tr_final_payment_method_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('invoices', 'tr_final_payment_method_id')) {
            Schema::table('invoices', function (Blueprint $table): void {
                $table->dropColumn('tr_final_payment_method_id');
            });
        }
    }
};
