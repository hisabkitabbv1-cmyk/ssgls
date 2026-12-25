<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('company_id')->index();
            $table->string('subject_type', 50);
            $table->unsignedInteger('subject_id');
            $table->string('subject_number')->nullable();
            $table->string('actor_type', 20);
            $table->unsignedInteger('actor_id')->nullable()->index();
            $table->string('actor_name')->nullable();
            $table->string('action', 80);
            $table->string('source', 100);
            $table->uuid('correlation_id')->index();
            $table->string('dedupe_key')->nullable()->unique();
            $table->json('changes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at')->index();

            $table->index(['company_id', 'subject_type', 'subject_id', 'id'], 'audit_subject_timeline');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_events');
    }
};
