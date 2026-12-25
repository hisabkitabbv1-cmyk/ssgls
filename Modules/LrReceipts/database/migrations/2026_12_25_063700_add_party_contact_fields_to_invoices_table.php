<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'tr_consignor',
        'tr_consignor_phone',
        'tr_consignor_gst',
        'tr_consignee',
        'tr_consignee_phone',
        'tr_consignee_gst',
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $column) {
            if (Schema::hasColumn('invoices', $column)) {
                continue;
            }

            Schema::table('invoices', function (Blueprint $table) use ($column): void {
                $table->string($column)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $column) {
            if (Schema::hasColumn('invoices', $column)) {
                Schema::table('invoices', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
