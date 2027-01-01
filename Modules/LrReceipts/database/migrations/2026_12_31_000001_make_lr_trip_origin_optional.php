<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lr_trips', function (Blueprint $table): void {
            $table->string('origin_name')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('lr_trips')->whereNull('origin_name')->update(['origin_name' => '']);

        Schema::table('lr_trips', function (Blueprint $table): void {
            $table->string('origin_name')->nullable(false)->change();
        });
    }
};
