<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = ['from_name', 'to_name', 'no_of_packages', 'actual_weight', 'charged_weight'];
        $previous = 'destination_stop_id';
        foreach ($columns as $column) {
            if (! Schema::hasColumn('lr_journey_legs', $column)) {
                Schema::table('lr_journey_legs', function (Blueprint $table) use ($column, $previous): void {
                    $table->string($column)->nullable()->after($previous);
                });
            }
            $previous = $column;
        }
    }

    public function down(): void
    {
        $columns = ['from_name', 'to_name', 'no_of_packages', 'actual_weight', 'charged_weight'];
        $existing = array_values(array_filter($columns, fn (string $column): bool => Schema::hasColumn('lr_journey_legs', $column)));
        if ($existing !== []) {
            Schema::table('lr_journey_legs', function (Blueprint $table) use ($existing): void {
                $table->dropColumn($existing);
            });
        }
    }
};
