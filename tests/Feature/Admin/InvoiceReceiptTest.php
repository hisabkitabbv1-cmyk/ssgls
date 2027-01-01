<?php

use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function () {
    // HisabKitab feature — the receipt behavior under test needs the module on.
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();

    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $user = User::find(1);
    $this->companyId = $user->companies()->first()->id;
    $this->withHeaders([
        'company' => $this->companyId,
    ]);
    Sanctum::actingAs(
        $user,
        ['*']
    );
});

test('consignment lookup returns the LR receipt line booked with the number', function () {
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => 'CN-1001',
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'CN-1001',
                'quantity' => 1,
                'price' => 50000,
                'total' => 50000,
                'tr_consignment_number' => 'CN-1001',
                'tr_consignment_date' => '2026-11-20',
                'tr_party_inv_no' => 'PI-77',
                'tr_from_name' => 'Hubli',
                'tr_to_name' => 'Bangalore',
                'tr_truck_no' => 'KA25AB1234',
                'tr_pkg' => 'Boxes',
                'tr_pkg_weight' => '500 kg',
                'tr_rate' => 1200,
                'tr_lr_charge' => 30000,
                'tr_dd_charge' => 10000,
                'tr_other_charge' => 10000,
            ]),
        ],
    ]))->assertOk();

    $response = getJson('api/v1/consignments/lookup?number=CN-1001');

    $response->assertOk();

    $match = $response->json('data.0');

    expect($match)->not->toBeNull()
        ->and($match['tr_consignment_number'])->toBe('CN-1001')
        ->and($match['tr_from_name'])->toBe('HUBLI')
        ->and($match['tr_to_name'])->toBe('BANGALORE')
        ->and($match['tr_truck_no'])->toBe('KA25AB1234')
        ->and($match['tr_pkg'])->toBe('Boxes')
        ->and($match['tr_rate'])->toBe(1200)
        ->and($match['tr_lr_charge'])->toBe(30000);
});

test('consignment lookup matches the number case-insensitively', function () {
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => 'CN-2002',
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'CN-2002',
                'quantity' => 1,
                'price' => 1000,
                'total' => 1000,
                'tr_consignment_number' => 'CN-2002',
                'tr_from_name' => 'Dharwad',
            ]),
        ],
    ]))->assertOk();

    getJson('api/v1/consignments/lookup?number=cn-2002')
        ->assertOk()
        ->assertJsonPath('data.0.tr_from_name', 'DHARWAD');
});

test('consignment lookup only sees the acting company and LR receipts', function () {
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => 'CN-3003',
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'CN-3003',
                'quantity' => 1,
                'price' => 1000,
                'total' => 1000,
                'tr_consignment_number' => 'CN-3003',
                'tr_from_name' => 'Hubli',
            ]),
        ],
    ]))->assertOk();

    // Another company's consignment must not come back.
    DB::table('invoices')
        ->where('invoice_number', 'CN-3003')
        ->update(['company_id' => $this->companyId + 1]);

    getJson('api/v1/consignments/lookup?number=CN-3003')
        ->assertOk()
        ->assertJson(['data' => []]);

    // An ordinary invoice's line with the same number is not an LR receipt.
    DB::table('invoices')
        ->where('invoice_number', 'CN-3003')
        ->update([
            'company_id' => $this->companyId,
            'type' => Invoice::TYPE_INVOICE,
            'template_name' => 'invoice',
        ]);

    getJson('api/v1/consignments/lookup?number=CN-3003')
        ->assertOk()
        ->assertJson(['data' => []]);
});

test('consignment lookup with an empty number returns no results', function () {
    getJson('api/v1/consignments/lookup?number=')
        ->assertOk()
        ->assertJson(['data' => []]);
});

test('create invoice receipt persists the consignment line with the package type', function () {
    // The consignment must be an existing LR receipt, so it is created first.
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => 'CN-4004',
        'items' => [
            InvoiceItem::factory()->raw(['name' => 'CN-4004', 'quantity' => 1, 'price' => 60000, 'total' => 60000, 'tr_consignment_number' => 'CN-4004']),
        ],
    ]))->assertOk();
    $lr = Invoice::query()->where('invoice_number', 'CN-4004')->firstOrFail();

    $payload = Invoice::factory()->raw([
        'customer_id' => $lr->customer_id,
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'CN-4004',
                'quantity' => 1,
                'price' => 60000,
                'total' => 60000,
                'tr_consignment_number' => 'CN-4004',
                'tr_pkg' => 'Bags',
                'tr_pkg_weight' => '250 kg',
                'tr_lr_charge' => 40000,
                'tr_dd_charge' => 12000,
                'tr_other_charge' => 8000,
            ]),
        ],
    ]);

    postJson('api/v1/invoices', $payload)->assertOk();

    $this->assertDatabaseHas('invoices', [
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
    ]);

    $this->assertDatabaseHas('invoice_items', [
        'source_lr_invoice_id' => $lr->id,
        'tr_consignment_number' => 'CN-4004',
        'tr_pkg' => 'Bags',
        'tr_pkg_weight' => '250 kg',
        'tr_lr_charge' => 40000,
        'tr_dd_charge' => 12000,
        'tr_other_charge' => 8000,
        'price' => 60000,
    ]);
});

test('the invoice list leaves out receipts, and a receipt list still shows them', function () {
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'items' => [InvoiceItem::factory()->raw(['name' => 'Consignment', 'quantity' => 1, 'price' => 1000, 'total' => 1000])],
    ]))->assertOk();

    getJson('api/v1/invoices')->assertOk()->assertJsonCount(0, 'data');
    getJson('api/v1/invoices?type=LR_RECEIPT')->assertOk()->assertJsonCount(1, 'data');
});

test('lr receipt accepts integer or string tr_goods_value and requires integer tr_rate', function () {
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => 'CN-5005',
        'tr_goods_value' => 5000000,
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'CN-5005',
                'quantity' => 1,
                'price' => 10000,
                'total' => 10000,
                'tr_rate' => 1500,
            ]),
        ],
    ]))->assertOk()
        ->assertJsonPath('data.tr_goods_value', 5000000)
        ->assertJsonPath('data.items.0.tr_rate', 1500);

    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => 'CN-5006',
        'tr_goods_value' => 'Copper wire',
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'CN-5006',
                'quantity' => 1,
                'price' => 10000,
                'total' => 10000,
                'tr_rate' => 2500,
            ]),
        ],
    ]))->assertOk()
        ->assertJsonPath('data.tr_goods_value', 'Copper wire');

    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => 'CN-5007',
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'CN-5007',
                'quantity' => 1,
                'price' => 10000,
                'total' => 10000,
                'tr_rate' => 'Rs. 12/kg',
            ]),
        ],
    ]))->assertStatus(422)
        ->assertJsonValidationErrors(['items.0.tr_rate']);
});
