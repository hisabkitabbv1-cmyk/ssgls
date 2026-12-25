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

test('create lorry receipt persists trip, vehicle and party details', function () {
    $payload = Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'tr_paid_to' => 'Ravi Transport',
        'tr_final_paid_to' => 'Ravi Transport',
        'tr_body_type' => 'Open',
        'tr_make' => 'Tata',
        'tr_vehicle_model' => '407',
        'tr_colour' => 'White',
        'tr_chasis_no' => 'MAT123456',
        'tr_engine_no' => 'ENG789',
        'tr_loaded_by' => 'Self',
        'tr_balance_amount' => 15000,
        'tr_final_balance_paid_at' => 'Hubli',
        'tr_owner_name' => 'Ravi',
        'tr_owner_phone' => '9876543210',
        'tr_owner_address' => 'Hubli, Karnataka',
        'tr_owner_bank_account_no' => 'SBIN0001234',
        'tr_owner_pan_no' => 'ABCDE1234F',
        'tr_driver_name' => 'Mahesh',
        'tr_driver_licence_no' => 'KA123456',
        'tr_driver_licence_date' => '2020-01-15',
        'tr_driver_rto_address' => 'Hubli RTO',
        'tr_driver_valid_up_to' => '2030-01-15',
        'tr_broker_name' => 'Suresh',
        'tr_broker_pan_no' => 'PQRSX5678K',
        'tr_advice_date' => '2026-11-20',
        'tr_broker_bank_account_no' => 'HDFC0009876',
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'Lorry Hire',
                'quantity' => 1,
                'price' => 25000,
                'total' => 25000,
            ]),
        ],
    ]);

    $response = postJson('api/v1/invoices', $payload);

    $response->assertOk();

    $this->assertDatabaseHas('invoices', [
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'tr_paid_to' => 'Ravi Transport',
        'tr_body_type' => 'Open',
        'tr_vehicle_model' => '407',
        'tr_chasis_no' => 'MAT123456',
        'tr_balance_amount' => 15000,
        'tr_final_balance_paid_at' => 'Hubli',
        'tr_owner_name' => 'Ravi',
        'tr_owner_pan_no' => 'ABCDE1234F',
        'tr_driver_name' => 'Mahesh',
        'tr_driver_licence_date' => '2020-01-15',
        'tr_broker_name' => 'Suresh',
        'tr_advice_date' => '2026-11-20',
    ]);
});

test('lorry receipt show endpoint exposes the party details', function () {
    $invoice = Invoice::factory()->create([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'tr_paid_to' => 'Ravi Transport',
        'tr_owner_name' => 'Ravi',
        'tr_driver_name' => 'Mahesh',
        'tr_broker_name' => 'Suresh',
        'tr_net_amount_payable' => 25000,
    ]);

    $response = getJson("api/v1/invoices/{$invoice->id}");

    $response->assertOk()
        ->assertJsonPath('data.tr_paid_to', 'Ravi Transport')
        ->assertJsonPath('data.tr_owner_name', 'Ravi')
        ->assertJsonPath('data.tr_driver_name', 'Mahesh')
        ->assertJsonPath('data.tr_broker_name', 'Suresh')
        ->assertJsonPath('data.tr_net_amount_payable', 25000);
});

test('lorry party profiles endpoint lists company profiles', function () {
    DB::table('tr_lorry_party_profiles')->insert([
        [
            'company_id' => $this->companyId,
            'customer_id' => 1,
            'type' => 'owner',
            'name' => 'Ravi Owner',
            'phone' => '9876543210',
        ],
        [
            'company_id' => $this->companyId,
            'customer_id' => 1,
            'type' => 'driver',
            'name' => 'Mahesh Driver',
            'phone' => '9876000000',
        ],
        [
            'company_id' => 999,
            'customer_id' => 1,
            'type' => 'owner',
            'name' => 'Other Company Profile',
            'phone' => '1111111111',
        ],
    ]);

    $response = getJson('/api/v1/lorry-party-profiles');

    $response->assertOk();

    $names = collect($response->json('data'))->pluck('name');

    expect($names)->toContain('Ravi Owner')
        ->toContain('Mahesh Driver')
        ->not->toContain('Other Company Profile');
});

test('lorry party profiles endpoint filters by type', function () {
    DB::table('tr_lorry_party_profiles')->insert([
        [
            'company_id' => $this->companyId,
            'customer_id' => 1,
            // The legacy system stores the party kind in capitals.
            'type' => 'OWNER',
            'name' => 'Ravi Owner',
            'phone' => '9876543210',
        ],
        [
            'company_id' => $this->companyId,
            'customer_id' => 1,
            'type' => 'DRIVER',
            'name' => 'Mahesh Driver',
            'phone' => '9876000000',
        ],
    ]);

    // The filter is case-insensitive: the form asks for the lowercase kind.
    $response = getJson('/api/v1/lorry-party-profiles?type=owner');

    $response->assertOk();

    $names = collect($response->json('data'))->pluck('name');

    expect($names)->toContain('Ravi Owner')
        ->not->toContain('Mahesh Driver');
});
