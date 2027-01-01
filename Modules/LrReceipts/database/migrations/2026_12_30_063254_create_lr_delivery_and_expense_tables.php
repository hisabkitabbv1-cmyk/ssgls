<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lr_delivery_events')) {
            Schema::create('lr_delivery_events', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('company_id')->index();
                $table->unsignedInteger('lr_invoice_id')->index();
                $table->unsignedInteger('journey_leg_id')->index();
                $table->unsignedInteger('trip_stop_id')->index();
                $table->string('outcome', 30)->index();
                $table->string('receiver_name')->nullable();
                $table->string('receiver_phone', 40)->nullable();
                $table->dateTime('occurred_at');
                $table->unsignedInteger('actor_id')->nullable();
                $table->text('reason')->nullable();
                $table->text('notes')->nullable();
                $table->string('migration_source', 80)->nullable();
                $table->unsignedInteger('follow_up_assignee_id')->nullable();
                $table->dateTime('follow_up_due_at')->nullable();
                $table->timestamps();
                $table->index(['company_id', 'outcome']);
            });
        }

        if (! Schema::hasTable('lr_trip_expenses')) {
            Schema::create('lr_trip_expenses', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('company_id')->index();
                $table->unsignedInteger('trip_id')->index();
                $table->string('category', 80);
                $table->unsignedBigInteger('amount');
                $table->date('expense_date');
                $table->text('notes')->nullable();
                $table->unsignedInteger('expense_id')->nullable()->index();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lr_trip_expenses');
        Schema::dropIfExists('lr_delivery_events');
    }
};
