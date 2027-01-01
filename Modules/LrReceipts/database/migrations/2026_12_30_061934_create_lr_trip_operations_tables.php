<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lr_vehicles')) {
            Schema::create('lr_vehicles', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('company_id')->index();
                $table->string('registration_number', 40);
                $table->string('vehicle_type', 80)->nullable();
                $table->decimal('capacity', 12, 2)->nullable();
                $table->string('capacity_unit', 20)->nullable();
                $table->unsignedInteger('owner_profile_id')->nullable()->index();
                $table->string('status', 20)->default('ACTIVE')->index();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'registration_number']);
            });
        }

        if (! Schema::hasTable('lr_trips')) {
            Schema::create('lr_trips', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('company_id')->index();
                $table->string('trip_number', 40)->nullable()->unique();
                $table->string('carriage_type', 20);
                $table->string('status', 20)->default('PLANNED')->index();
                $table->unsignedInteger('vehicle_id')->nullable()->index();
                $table->unsignedInteger('driver_profile_id')->nullable()->index();
                $table->unsignedBigInteger('selected_device_id')->nullable()->index();
                $table->unsignedInteger('lorry_invoice_id')->nullable()->unique();
                $table->string('vehicle_registration_number', 40)->nullable();
                $table->string('vehicle_type', 80)->nullable();
                $table->string('driver_name')->nullable();
                $table->string('driver_phone', 40)->nullable();
                $table->string('driver_licence_no')->nullable();
                $table->string('origin_name');
                $table->text('origin_address')->nullable();
                $table->dateTime('planned_dispatch_at')->nullable()->index();
                $table->dateTime('dispatched_at')->nullable();
                $table->unsignedInteger('dispatched_by')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->unsignedInteger('completed_by')->nullable();
                $table->dateTime('cancelled_at')->nullable();
                $table->unsignedInteger('cancelled_by')->nullable();
                $table->text('cancellation_reason')->nullable();
                $table->string('migration_source', 80)->nullable();
                $table->timestamps();
                $table->index(['company_id', 'status']);
            });
        }

        if (! Schema::hasTable('lr_trip_stops')) {
            Schema::create('lr_trip_stops', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('company_id')->index();
                $table->unsignedInteger('trip_id')->index();
                $table->unsignedInteger('sequence')->default(1);
                $table->string('stop_type', 20)->default('DELIVERY');
                $table->string('destination_name');
                $table->text('address')->nullable();
                $table->string('contact_name')->nullable();
                $table->string('contact_phone', 40)->nullable();
                $table->dateTime('planned_arrival_at')->nullable();
                $table->dateTime('arrived_at')->nullable();
                $table->unsignedInteger('arrived_by')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->string('status', 20)->default('PENDING')->index();
                $table->timestamps();
                $table->unique(['trip_id', 'sequence']);
            });
        }

        if (! Schema::hasTable('lr_journey_legs')) {
            Schema::create('lr_journey_legs', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('company_id')->index();
                $table->unsignedInteger('lr_invoice_id')->index();
                $table->unsignedInteger('trip_id')->index();
                $table->unsignedInteger('destination_stop_id')->nullable()->index();
                $table->unsignedInteger('leg_sequence')->default(1);
                $table->string('status', 30)->default('ASSIGNED')->index();
                $table->boolean('active')->default(true)->index();
                $table->dateTime('assigned_at');
                $table->unsignedInteger('assigned_by')->nullable();
                $table->dateTime('dispatched_at')->nullable();
                $table->dateTime('ended_at')->nullable();
                $table->unsignedInteger('ended_by')->nullable();
                $table->text('transfer_reason')->nullable();
                $table->string('migration_source', 80)->nullable();
                $table->timestamps();
                $table->index(['company_id', 'active']);
                $table->index(['lr_invoice_id', 'active']);
                $table->index(['trip_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lr_journey_legs');
        Schema::dropIfExists('lr_trip_stops');
        Schema::dropIfExists('lr_trips');
        Schema::dropIfExists('lr_vehicles');
    }
};
