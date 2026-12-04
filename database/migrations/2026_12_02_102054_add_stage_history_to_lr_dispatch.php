<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Hisabkitabb v1 — the dispatch board's stages now follow the records, so each
// LR keeps when it entered its current stage, and every change is written to
// lr_dispatch_events. Additive: existing rows are untouched.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('lr_dispatch_entries', 'stage_changed_at')) {
            Schema::table('lr_dispatch_entries', function (Blueprint $table): void {
                $table->timestamp('stage_changed_at')->nullable();
            });
        }

        if (! Schema::hasTable('lr_dispatch_events')) {
            Schema::create('lr_dispatch_events', function (Blueprint $table): void {
                $table->id();
                $table->unsignedInteger('company_id')->index();
                $table->unsignedInteger('invoice_id')->index();
                $table->string('from_status', 20)->nullable();
                $table->string('to_status', 20);
                $table->timestamp('changed_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lr_dispatch_events');

        if (Schema::hasColumn('lr_dispatch_entries', 'stage_changed_at')) {
            Schema::table('lr_dispatch_entries', function (Blueprint $table): void {
                $table->dropColumn('stage_changed_at');
            });
        }
    }
};
