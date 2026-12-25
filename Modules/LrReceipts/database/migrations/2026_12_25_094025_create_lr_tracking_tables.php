<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lr_tracking_devices')) {
            Schema::create('lr_tracking_devices', function (Blueprint $table): void {
                $table->id();
                $table->unsignedInteger('company_id')->index();
                $table->unsignedBigInteger('traccar_device_id');
                $table->string('unique_id', 100)->unique();
                $table->string('label', 100);
                $table->string('driver_name')->nullable();
                $table->string('driver_phone', 40)->nullable();
                $table->string('status', 20)->default('ACTIVE')->index();
                $table->dateTime('last_position_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'traccar_device_id']);
            });
        }

        if (! Schema::hasTable('lr_tracking_assignments')) {
            Schema::create('lr_tracking_assignments', function (Blueprint $table): void {
                $table->id();
                $table->unsignedInteger('company_id')->index();
                $table->unsignedBigInteger('device_id')->index();
                $table->unsignedInteger('lorry_invoice_id')->index();
                $table->unsignedInteger('started_by')->nullable();
                $table->unsignedInteger('ended_by')->nullable();
                $table->dateTime('started_at');
                $table->dateTime('ended_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'ended_at']);
                $table->index(['lorry_invoice_id', 'started_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lr_tracking_assignments');
        Schema::dropIfExists('lr_tracking_devices');
    }
};
