<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Hisabkitabb v1 — where each LR receipt stands on the dispatch board. An LR
// without a row is Booked, so nothing needs backfilling. `position` orders the
// cards within a column.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lr_dispatch_entries')) {
            return;
        }

        Schema::create('lr_dispatch_entries', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('company_id')->index();
            $table->unsignedInteger('invoice_id')->unique();
            $table->string('status', 20)->default('BOOKED');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lr_dispatch_entries');
    }
};
