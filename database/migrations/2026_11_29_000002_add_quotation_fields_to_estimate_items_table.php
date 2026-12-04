<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Hisabkitabb feature v1 — a quotation line is a station of the rate card:
// the station's name plus one rate column per vehicle capacity. The line's
// price and total stay at zero; the rates are reference prices.
return new class extends Migration
{
    /** One column per vehicle capacity, in metric tons. */
    private const CAPACITIES = ['9', '10', '12', '15', '18', '24', '30'];

    public function up(): void
    {
        Schema::table('estimate_items', function (Blueprint $table) {
            if (! Schema::hasColumn('estimate_items', 'tr_station_name')) {
                $table->text('tr_station_name')->nullable();
            }

            foreach (self::CAPACITIES as $mt) {
                $column = "tr_rate_{$mt}mt";

                if (! Schema::hasColumn('estimate_items', $column)) {
                    $table->decimal($column, 15, 2)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('estimate_items', function (Blueprint $table) {
            $columns = array_filter(
                array_merge(['tr_station_name'], array_map(fn (string $mt): string => "tr_rate_{$mt}mt", self::CAPACITIES)),
                fn (string $column): bool => Schema::hasColumn('estimate_items', $column)
            );

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
