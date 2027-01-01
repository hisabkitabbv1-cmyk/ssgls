<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('lr_tracking_devices', 'driver_profile_id')) {
            Schema::table('lr_tracking_devices', function (Blueprint $table): void {
                $table->unsignedInteger('driver_profile_id')->nullable()->index();
            });
        }

        if (! Schema::hasColumn('lr_tracking_assignments', 'trip_id')) {
            Schema::table('lr_tracking_assignments', function (Blueprint $table): void {
                $table->unsignedInteger('trip_id')->nullable()->index();
            });
        }

        Schema::table('lr_tracking_assignments', function (Blueprint $table): void {
            $table->unsignedInteger('lorry_invoice_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('lr_tracking_assignments', function (Blueprint $table): void {
            $table->dropColumn('trip_id');
            $table->unsignedInteger('lorry_invoice_id')->nullable(false)->change();
        });
        Schema::table('lr_tracking_devices', function (Blueprint $table): void {
            $table->dropColumn('driver_profile_id');
        });
    }
};
