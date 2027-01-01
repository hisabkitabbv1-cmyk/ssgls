<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('lr_pod_reviews', function (Blueprint $table): void {
            $table->unsignedInteger('media_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('lr_pod_reviews')->whereNull('media_id')->delete();

        Schema::table('lr_pod_reviews', function (Blueprint $table): void {
            $table->unsignedInteger('media_id')->nullable(false)->change();
        });
    }
};
