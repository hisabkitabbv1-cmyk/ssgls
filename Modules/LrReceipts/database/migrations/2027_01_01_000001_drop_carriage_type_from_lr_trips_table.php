<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('lr_trips', 'carriage_type')) {
            Schema::table('lr_trips', function (Blueprint $table): void {
                $table->dropColumn('carriage_type');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('lr_trips', 'carriage_type')) {
            Schema::table('lr_trips', function (Blueprint $table): void {
                $table->string('carriage_type', 20)->nullable();
            });
        }
    }
};
