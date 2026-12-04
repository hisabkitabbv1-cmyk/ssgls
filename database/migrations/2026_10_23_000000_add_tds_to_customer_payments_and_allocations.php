<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * HisabKitab feature — TDS (Tax Deducted at Source) support on customer payments and invoice allocations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('customer_payments', 'tds_amount')) {
            Schema::table('customer_payments', function (Blueprint $table): void {
                $table->unsignedBigInteger('tds_amount')->default(0)->after('amount');
            });
        }

        if (! Schema::hasColumn('customer_payments', 'base_tds_amount')) {
            Schema::table('customer_payments', function (Blueprint $table): void {
                $table->unsignedBigInteger('base_tds_amount')->default(0)->after('base_amount');
            });
        }

        if (! Schema::hasColumn('customer_payment_allocations', 'tds_amount')) {
            Schema::table('customer_payment_allocations', function (Blueprint $table): void {
                $table->unsignedBigInteger('tds_amount')->default(0)->after('amount');
            });
        }

        if (! Schema::hasColumn('customer_payment_allocations', 'base_tds_amount')) {
            Schema::table('customer_payment_allocations', function (Blueprint $table): void {
                $table->unsignedBigInteger('base_tds_amount')->default(0)->after('base_amount');
            });
        }
    }

    public function down(): void
    {
        $allocationCols = array_values(array_filter(
            ['tds_amount', 'base_tds_amount'],
            fn (string $col): bool => Schema::hasColumn('customer_payment_allocations', $col),
        ));

        if ($allocationCols !== []) {
            Schema::table('customer_payment_allocations', function (Blueprint $table) use ($allocationCols): void {
                $table->dropColumn($allocationCols);
            });
        }

        $paymentCols = array_values(array_filter(
            ['tds_amount', 'base_tds_amount'],
            fn (string $col): bool => Schema::hasColumn('customer_payments', $col),
        ));

        if ($paymentCols !== []) {
            Schema::table('customer_payments', function (Blueprint $table) use ($paymentCols): void {
                $table->dropColumn($paymentCols);
            });
        }
    }
};
