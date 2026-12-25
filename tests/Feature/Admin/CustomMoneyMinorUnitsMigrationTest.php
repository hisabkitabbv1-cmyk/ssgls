<?php

// HisabKitab feature

use App\Domains\Sales\Models\EstimateItem;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Support\Facades\Artisan;

use function Tests\migrateLrReceiptsSchema;

beforeEach(function (): void {
    migrateLrReceiptsSchema();
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
});

test('legacy custom money converts to minor units without rescaling lorry money', function (): void {
    $lr = Invoice::factory()->create([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'tr_goods_value' => '2192587/-',
        'tr_basic_freight' => 43987,
        'tr_docket_charge' => 100,
        'tr_net_amount' => 45587,
        'total' => 4558700,
    ]);

    $descriptiveGoods = Invoice::factory()->create([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'tr_goods_value' => 'Copper wire',
    ]);

    $invoiceReceipt = Invoice::factory()->create([
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
    ]);

    $line = InvoiceItem::factory()->create([
        'invoice_id' => $invoiceReceipt->id,
        'tr_rate' => 120,
        'tr_lr_charge' => 100,
        'tr_dd_charge' => 25,
        'tr_other_charge' => 10,
    ]);

    $quotationLine = EstimateItem::factory()->create([
        'tr_rate_9mt' => 9000,
        'tr_rate_30mt' => 23000,
    ]);

    $lorry = Invoice::factory()->create([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'tr_lorry_hire_amount' => 9900000,
        'tr_net_amount_payable' => 9900000,
        'total' => 9900000,
    ]);

    $migration = require database_path('migrations/2026_12_07_205939_convert_custom_money_to_minor_units.php');
    $migration->up();

    expect((int) $lr->fresh()->tr_goods_value)->toBe(219258700)
        ->and((int) $lr->fresh()->tr_basic_freight)->toBe(4398700)
        ->and((int) $lr->fresh()->tr_docket_charge)->toBe(10000)
        ->and((int) $lr->fresh()->tr_net_amount)->toBe(4558700)
        ->and((int) $lr->fresh()->total)->toBe(4558700)
        ->and($descriptiveGoods->fresh()->tr_goods_value)->toBe('Copper wire')
        ->and((int) $line->fresh()->tr_rate)->toBe(12000)
        ->and((int) $line->fresh()->tr_lr_charge)->toBe(10000)
        ->and((int) $line->fresh()->tr_dd_charge)->toBe(2500)
        ->and((int) $line->fresh()->tr_other_charge)->toBe(1000)
        ->and((int) $quotationLine->fresh()->tr_rate_9mt)->toBe(900000)
        ->and((int) $quotationLine->fresh()->tr_rate_30mt)->toBe(2300000)
        ->and((int) $lorry->fresh()->tr_lorry_hire_amount)->toBe(9900000)
        ->and((int) $lorry->fresh()->tr_net_amount_payable)->toBe(9900000)
        ->and((int) $lorry->fresh()->total)->toBe(9900000);
});
