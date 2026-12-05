<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Hisabkitabb feature v1 changes
//
// Adds the two LR Receipt fields the create form still lacked against the
// upstream design: the FOV freight charge (a seventh charge of the Freight
// Details card, part of the net amount) and the trip Time. Both are nullable,
// so existing receipts are untouched.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('invoices', 'tr_fov')) {
            Schema::table('invoices', function (Blueprint $table): void {
                $table->bigInteger('tr_fov')->nullable()->after('tr_hamali');
            });
        }

        if (! Schema::hasColumn('invoices', 'tr_time')) {
            Schema::table('invoices', function (Blueprint $table): void {
                $table->text('tr_time')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('invoices', 'tr_fov')) {
            Schema::table('invoices', function (Blueprint $table): void {
                $table->dropColumn('tr_fov');
            });
        }

        if (Schema::hasColumn('invoices', 'tr_time')) {
            Schema::table('invoices', function (Blueprint $table): void {
                $table->dropColumn('tr_time');
            });
        }
    }
};
