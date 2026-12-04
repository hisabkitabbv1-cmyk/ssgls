<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Hisabkitabb feature v1 changes
//
// The invoice receipt's consignment card keeps the package type ("Pkg") and
// the shipment weight apart; the legacy line only carried the combined
// tr_pkg_weight, so the type gets its own nullable column.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('invoice_items', 'tr_pkg')) {
            Schema::table('invoice_items', function (Blueprint $table): void {
                $table->string('tr_pkg')->nullable()->after('tr_pkg_weight');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('invoice_items', 'tr_pkg')) {
            Schema::table('invoice_items', function (Blueprint $table): void {
                $table->dropColumn('tr_pkg');
            });
        }
    }
};
