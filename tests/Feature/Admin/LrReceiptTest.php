<?php

use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Support\Facades\Artisan;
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
    $this->withHeaders([
        'company' => $user->companies()->first()->id,
    ]);
    Sanctum::actingAs(
        $user,
        ['*']
    );
});

test('create lr receipt persists fov, time and freight charges', function () {
    $payload = Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'tr_time' => '14:30',
        'tr_fov' => 500,
        'tr_basic_freight' => 10000,
        'tr_hamali' => 2000,
        'tr_local_collection' => 1500,
        'tr_door_delivery' => 1000,
        'tr_docket_charge' => 10000,
        'tr_other_charge' => 500,
        'tr_net_amount' => 25000,
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'Freight',
                'quantity' => 1,
                'price' => 25000,
                'total' => 25000,
            ]),
        ],
    ]);

    $response = postJson('api/v1/invoices', $payload);

    $response->assertOk();

    $this->assertDatabaseHas('invoices', [
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'tr_time' => '14:30',
        'tr_fov' => 500,
        'tr_hamali' => 2000,
        'tr_docket_charge' => 10000,
        'tr_net_amount' => 25000,
    ]);
});

test('lr receipt show endpoint exposes fov and time', function () {
    $invoice = Invoice::factory()->create([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'tr_time' => '09:15',
        'tr_fov' => 750,
        'tr_net_amount' => 18750,
    ]);

    $response = getJson("api/v1/invoices/{$invoice->id}");

    $response->assertOk()
        ->assertJsonPath('data.tr_fov', 750)
        ->assertJsonPath('data.tr_time', '09:15')
        ->assertJsonPath('data.tr_net_amount', 18750);
});

test('lr receipt rejects an invalid fov', function () {
    $payload = Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'tr_fov' => -100,
        'items' => [InvoiceItem::factory()->raw()],
    ]);

    postJson('api/v1/invoices', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('tr_fov');
});
