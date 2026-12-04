<?php

use App\Support\PublicToken;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// HisabKitab feature
return new class extends Migration
{
    public function up(): void
    {
        // The shareable hash behind a supplier payment's PDF receipt, the
        // same way a sales payment's receipt is served by its hash.
        if (! Schema::hasColumn('supplier_payments', 'unique_hash')) {
            Schema::table('supplier_payments', function (Blueprint $table): void {
                $table->string('unique_hash')->nullable()->unique();
            });
        }

        // Existing payments get one; nothing may share a hash.
        foreach (DB::table('supplier_payments')->whereNull('unique_hash')->get() as $payment) {
            do {
                $hash = PublicToken::make();
            } while (DB::table('supplier_payments')->where('unique_hash', $hash)->exists());

            DB::table('supplier_payments')
                ->where('id', $payment->id)
                ->update(['unique_hash' => $hash]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('supplier_payments', 'unique_hash')) {
            Schema::table('supplier_payments', function (Blueprint $table): void {
                $table->dropColumn('unique_hash');
            });
        }
    }
};
