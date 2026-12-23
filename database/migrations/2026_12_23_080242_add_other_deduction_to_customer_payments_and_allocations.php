<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transport payments may settle part of an invoice with deductions other
     * than TDS. Amounts are stored in the payment currency and company currency.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('customer_payments', 'other_deduction_amount')) {
            Schema::table('customer_payments', function (Blueprint $table): void {
                $table->unsignedBigInteger('other_deduction_amount')->default(0)->after('tds_amount');
            });
        }

        if (! Schema::hasColumn('customer_payments', 'base_other_deduction_amount')) {
            Schema::table('customer_payments', function (Blueprint $table): void {
                $table->unsignedBigInteger('base_other_deduction_amount')->default(0)->after('base_tds_amount');
            });
        }

        if (! Schema::hasColumn('customer_payment_allocations', 'other_deduction_amount')) {
            Schema::table('customer_payment_allocations', function (Blueprint $table): void {
                $table->unsignedBigInteger('other_deduction_amount')->default(0)->after('tds_amount');
            });
        }

        if (! Schema::hasColumn('customer_payment_allocations', 'base_other_deduction_amount')) {
            Schema::table('customer_payment_allocations', function (Blueprint $table): void {
                $table->unsignedBigInteger('base_other_deduction_amount')->default(0)->after('base_tds_amount');
            });
        }
    }

    public function down(): void
    {
        $allocationColumns = array_values(array_filter(
            ['other_deduction_amount', 'base_other_deduction_amount'],
            fn (string $column): bool => Schema::hasColumn('customer_payment_allocations', $column),
        ));

        if ($allocationColumns !== []) {
            Schema::table('customer_payment_allocations', function (Blueprint $table) use ($allocationColumns): void {
                $table->dropColumn($allocationColumns);
            });
        }

        $paymentColumns = array_values(array_filter(
            ['other_deduction_amount', 'base_other_deduction_amount'],
            fn (string $column): bool => Schema::hasColumn('customer_payments', $column),
        ));

        if ($paymentColumns !== []) {
            Schema::table('customer_payments', function (Blueprint $table) use ($paymentColumns): void {
                $table->dropColumn($paymentColumns);
            });
        }
    }
};
