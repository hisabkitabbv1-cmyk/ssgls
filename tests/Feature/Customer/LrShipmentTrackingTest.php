<?php

namespace Tests\Feature\Customer;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Support\Modules\ModuleSwitch;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Modules\LrReceipts\Models\LorryReceiptLrLink;
use Modules\LrReceipts\Models\LrDispatchEntry;
use Modules\LrReceipts\Models\LrTrackingAssignment;
use Modules\LrReceipts\Models\LrTrackingDevice;

use function Pest\Laravel\getJson;
use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DemoSeeder::class);
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();
    Carbon::setTestNow('2026-12-25 14:30:00');

    $this->customer = Customer::factory()->create();
    CompanySetting::setSettings(['module_lr_receipts' => 'YES'], $this->customer->company_id);
    app()->forgetInstance(ModuleSwitch::CACHE_KEY);
    Sanctum::actingAs($this->customer, ['*'], 'customer');

    config()->set('services.traccar.api_url', 'http://traccar.test');
    config()->set('services.traccar.username', 'service');
    config()->set('services.traccar.password', 'secret');
    config()->set('network.allowed_private_hosts.traccar', ['http://traccar.test']);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

/** @return array{lr: Invoice, lorry: Invoice} */
function customerTrackingShipment(Customer $customer, string $number, string $status = 'IN_TRANSIT'): array
{
    $lorry = Invoice::factory()->create([
        'company_id' => $customer->company_id,
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'invoice_number' => "LORRY-{$number}",
        'tr_lorry_no' => 'KA25W1001',
        'tr_driver_phone' => 'private-driver-phone',
    ]);
    $lr = Invoice::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
        'type' => Invoice::TYPE_LR_RECEIPT,
        'invoice_number' => "LR-{$number}",
    ]);
    InvoiceItem::factory()->create([
        'company_id' => $customer->company_id,
        'invoice_id' => $lr->id,
        'tr_from_name' => 'Hubballi',
        'tr_to_name' => 'Chennai',
    ]);
    LorryReceiptLrLink::query()->create([
        'company_id' => $customer->company_id,
        'lorry_invoice_id' => $lorry->id,
        'lr_invoice_id' => $lr->id,
    ]);
    LrDispatchEntry::query()->updateOrCreate([
        'invoice_id' => $lr->id,
    ], [
        'company_id' => $customer->company_id,
        'status' => $status,
    ]);

    return ['lr' => $lr, 'lorry' => $lorry];
}

function customerTrackingAssignment(Customer $customer, Invoice $lorry, int $remoteId): void
{
    $device = LrTrackingDevice::query()->create([
        'company_id' => $customer->company_id,
        'traccar_device_id' => $remoteId,
        'unique_id' => "private_setup_{$remoteId}",
        'label' => 'Private driver phone',
        'driver_phone' => 'private-driver-phone',
        'status' => 'ACTIVE',
    ]);
    LrTrackingAssignment::query()->create([
        'company_id' => $customer->company_id,
        'device_id' => $device->id,
        'lorry_invoice_id' => $lorry->id,
        'started_at' => now()->subHour(),
    ]);
}

/** @return array<string, mixed> */
function customerTrackingPosition(int $remoteId, ?Carbon $time = null): array
{
    $time ??= now();

    return [
        'id' => 501,
        'deviceId' => $remoteId,
        'latitude' => 15.8497,
        'longitude' => 74.4977,
        'fixTime' => $time->toIso8601String(),
        'serverTime' => $time->toIso8601String(),
        'valid' => true,
        'speed' => 50,
        'accuracy' => 8,
        'address' => 'Gokul Road, Hubballi, Karnataka',
    ];
}

test('customer tracking contains only owned in transit shipments and safe fields', function (): void {
    ['lr' => $lr, 'lorry' => $lorry] = customerTrackingShipment($this->customer, 'OWN');
    customerTrackingAssignment($this->customer, $lorry, 91);
    customerTrackingShipment($this->customer, 'DELIVERED', 'DELIVERED');

    $other = Customer::factory()->create(['company_id' => $this->customer->company_id]);
    ['lorry' => $otherLorry] = customerTrackingShipment($other, 'OTHER');
    customerTrackingAssignment($other, $otherLorry, 92);
    Http::fake(['http://traccar.test/api/positions' => Http::response([
        customerTrackingPosition(91), customerTrackingPosition(92),
    ])]);

    getJson("api/v1/{$this->customer->company->slug}/customer/lr-receipts/tracking")
        ->assertOk()
        ->assertJsonCount(1, 'data.shipments')
        ->assertJsonPath('data.shipments.0.lr_id', $lr->id)
        ->assertJsonPath('data.shipments.0.lr_number', 'LR-OWN')
        ->assertJsonPath('data.shipments.0.route_from', 'HUBBALLI')
        ->assertJsonPath('data.shipments.0.route_to', 'CHENNAI')
        ->assertJsonPath('data.shipments.0.vehicle_number', 'KA25W1001')
        ->assertJsonPath('data.shipments.0.dispatch_status', 'IN_TRANSIT')
        ->assertJsonPath('data.shipments.0.tracking_status', 'LIVE')
        ->assertJsonPath('data.shipments.0.position.address', 'Gokul Road, Hubballi, Karnataka')
        ->assertJsonPath('data.shipments.0.position.accuracy', 8)
        ->assertJsonMissingPath('data.shipments.0.driver_phone')
        ->assertJsonMissingPath('data.shipments.0.traccar_device_id')
        ->assertJsonMissingPath('data.shipments.0.position.id')
        ->assertJsonMissingPath('data.shipments.0.position.speed_kmh')
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('an in transit shipment without tracking remains visible and disappears on delivery', function (): void {
    customerTrackingShipment($this->customer, 'UNTRACKED');
    $url = "api/v1/{$this->customer->company->slug}/customer/lr-receipts/tracking";

    getJson($url)->assertOk()
        ->assertJsonCount(1, 'data.shipments')
        ->assertJsonPath('data.shipments.0.tracking_status', 'UNTRACKED')
        ->assertJsonPath('data.shipments.0.position', null);
    Http::assertNothingSent();

    LrDispatchEntry::query()->where('status', 'IN_TRANSIT')->update(['status' => 'DELIVERED']);
    getJson($url)->assertOk()->assertJsonCount(0, 'data.shipments');
});

test('an offline position retains coordinates and maps when its address is unavailable', function (): void {
    ['lorry' => $lorry] = customerTrackingShipment($this->customer, 'OFFLINE');
    customerTrackingAssignment($this->customer, $lorry, 91);
    $position = customerTrackingPosition(91, now()->subMinutes(20));
    $position['address'] = null;
    Http::fake(['http://traccar.test/api/positions' => Http::response([$position])]);

    getJson("api/v1/{$this->customer->company->slug}/customer/lr-receipts/tracking")
        ->assertOk()
        ->assertJsonPath('data.shipments.0.tracking_status', 'OFFLINE')
        ->assertJsonPath('data.shipments.0.position.address', null)
        ->assertJsonPath('data.shipments.0.position.latitude', 15.8497)
        ->assertJsonPath('data.shipments.0.position.longitude', 74.4977);
});

test('active shipments are returned newest LR first for the dashboard preview', function (): void {
    customerTrackingShipment($this->customer, 'FIRST');
    customerTrackingShipment($this->customer, 'SECOND');
    customerTrackingShipment($this->customer, 'THIRD');

    getJson("api/v1/{$this->customer->company->slug}/customer/lr-receipts/tracking")
        ->assertOk()
        ->assertJsonPath('data.shipments.0.lr_number', 'LR-THIRD')
        ->assertJsonPath('data.shipments.1.lr_number', 'LR-SECOND')
        ->assertJsonPath('data.shipments.2.lr_number', 'LR-FIRST');
});

test('customer tracking returns a safe error when Traccar is unavailable', function (): void {
    ['lorry' => $lorry] = customerTrackingShipment($this->customer, 'FAILURE');
    customerTrackingAssignment($this->customer, $lorry, 91);
    Http::fake(['http://traccar.test/api/positions' => Http::response(['secret' => 'hidden'], 500)]);

    getJson("api/v1/{$this->customer->company->slug}/customer/lr-receipts/tracking")
        ->assertStatus(502)
        ->assertExactJson(['message' => 'The tracking service is unavailable.']);
});
