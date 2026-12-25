<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lr_dispatch_events')) {
            return;
        }

        Schema::table('lr_dispatch_events', function (Blueprint $table): void {
            if (! Schema::hasColumn('lr_dispatch_events', 'actor_id')) {
                $table->unsignedInteger('actor_id')->nullable()->index()->after('invoice_id');
            }

            if (! Schema::hasColumn('lr_dispatch_events', 'source')) {
                $table->string('source', 100)->nullable()->after('to_status');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lr_dispatch_events')) {
            return;
        }

        Schema::table('lr_dispatch_events', function (Blueprint $table): void {
            foreach (['actor_id', 'source'] as $column) {
                if (Schema::hasColumn('lr_dispatch_events', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
