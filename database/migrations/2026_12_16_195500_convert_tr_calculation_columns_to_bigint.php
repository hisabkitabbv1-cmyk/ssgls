<?php

// HisabKitab feature — convert remaining transport calculation columns
// (item rates, challan settlement amounts, quotation capacity rates) to
// proper nullable BIGINT columns while keeping tr_goods_value as text so it
// can continue holding both integer minor units and descriptive text.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CHALLAN_MONEY_COLUMNS = [
        'tr_lorry_hire_amount',
        'tr_other_charges_amount',
        'tr_advance_amount',
        'tr_detention_amount',
        'tr_extra_hire_amount',
        'tr_final_other_amount',
        'tr_net_amount_payable',
        'tr_balance_amount',
        'tr_final_amount_paid',
    ];

    private const QUOTATION_RATE_COLUMNS = [
        'tr_rate_9mt',
        'tr_rate_10mt',
        'tr_rate_12mt',
        'tr_rate_15mt',
        'tr_rate_18mt',
        'tr_rate_24mt',
        'tr_rate_30mt',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('invoice_items') && Schema::hasColumn('invoice_items', 'tr_rate')) {
            $this->normalizeIntegerStrings('invoice_items', ['tr_rate']);

            Schema::table('invoice_items', function (Blueprint $table): void {
                $table->bigInteger('tr_rate')->nullable()->change();
            });
        }

        if (Schema::hasTable('invoices')) {
            $challanCols = array_values(array_filter(
                self::CHALLAN_MONEY_COLUMNS,
                static fn (string $col): bool => Schema::hasColumn('invoices', $col)
            ));

            if ($challanCols !== []) {
                $this->normalizeIntegerStrings('invoices', $challanCols);

                Schema::table('invoices', function (Blueprint $table) use ($challanCols): void {
                    foreach ($challanCols as $col) {
                        $table->bigInteger($col)->nullable()->change();
                    }
                });
            }
        }

        if (Schema::hasTable('estimate_items')) {
            $rateCols = array_values(array_filter(
                self::QUOTATION_RATE_COLUMNS,
                static fn (string $col): bool => Schema::hasColumn('estimate_items', $col)
            ));

            if ($rateCols !== []) {
                $this->normalizeIntegerStrings('estimate_items', $rateCols);

                Schema::table('estimate_items', function (Blueprint $table) use ($rateCols): void {
                    foreach ($rateCols as $col) {
                        $table->bigInteger($col)->nullable()->change();
                    }
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('estimate_items')) {
            $rateCols = array_values(array_filter(
                self::QUOTATION_RATE_COLUMNS,
                static fn (string $col): bool => Schema::hasColumn('estimate_items', $col)
            ));

            if ($rateCols !== []) {
                Schema::table('estimate_items', function (Blueprint $table) use ($rateCols): void {
                    foreach ($rateCols as $col) {
                        $table->decimal($col, 15, 2)->nullable()->change();
                    }
                });
            }
        }

        if (Schema::hasTable('invoices')) {
            $challanCols = array_values(array_filter(
                self::CHALLAN_MONEY_COLUMNS,
                static fn (string $col): bool => Schema::hasColumn('invoices', $col)
            ));

            if ($challanCols !== []) {
                Schema::table('invoices', function (Blueprint $table) use ($challanCols): void {
                    foreach ($challanCols as $col) {
                        $table->text($col)->nullable()->change();
                    }
                });
            }
        }

        if (Schema::hasTable('invoice_items') && Schema::hasColumn('invoice_items', 'tr_rate')) {
            Schema::table('invoice_items', function (Blueprint $table): void {
                $table->text('tr_rate')->nullable()->change();
            });
        }
    }

    /**
     * Coerce blank or quoted numeric text rows to clean integer strings (or null)
     * before altering columns to BIGINT on MySQL and SQLite.
     *
     * @param  list<string>  $columns
     */
    private function normalizeIntegerStrings(string $table, array $columns): void
    {
        DB::table($table)
            ->select(array_merge(['id'], $columns))
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($table, $columns): void {
                foreach ($rows as $row) {
                    $updates = [];

                    foreach ($columns as $col) {
                        $raw = $row->{$col};
                        if ($raw === null) {
                            continue;
                        }

                        if (is_int($raw)) {
                            continue;
                        }

                        $trimmed = trim(trim((string) $raw), "\"' ");

                        if ($trimmed === '') {
                            $updates[$col] = null;

                            continue;
                        }

                        if (preg_match('/^-?\d+(?:\.\d+)?$/', $trimmed) === 1) {
                            $coerced = (int) round((float) $trimmed);
                            if ((string) $raw !== (string) $coerced) {
                                $updates[$col] = $coerced;
                            }

                            continue;
                        }

                        $updates[$col] = null;
                    }

                    if ($updates !== []) {
                        DB::table($table)->where('id', $row->id)->update($updates);
                    }
                }
            });
    }
};
