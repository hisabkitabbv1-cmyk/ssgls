<?php

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Audit\Models\AuditEvent;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Modules\LrReceipts\Models\LorryReceiptLrLink;
use Modules\LrReceipts\Models\LrDispatchEntry;
use Modules\LrReceipts\Models\LrTrackingAssignment;
use Modules\LrReceipts\Models\LrTrackingDevice;
use Silber\Bouncer\BouncerFacade;

use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function (): void {
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();
    $this->seed(DatabaseSeeder::class);
    $this->seed(DemoSeeder::class);
    $this->user = User::findOrFail(1);
    $this->company = $this->user->companies()->firstOrFail();
    $this->withHeaders(['company' => $this->company->id]);
    Sanctum::actingAs($this->user, ['*']);
    config()->set('services.traccar.api_url', 'http://traccar.test');
    config()->set('services.traccar.username', 'service');
    config()->set('services.traccar.password', 'secret');
    config()->set('services.traccar.ingest_url', 'https://track.example.test');
    config()->set('network.allowed_private_hosts.traccar', ['http://traccar.test']);
});

/** @return array{lorry: Invoice, lrs: list<Invoice>} */
function liveTrackingLorry($test, string $number = 'TRIP-001', int $lrCount = 1): array
{
    $lorry = Invoice::factory()->create([
        'company_id' => $test->company->id,
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'invoice_number' => $number,
        'tr_lorry_no' => 'KA25W1001',
        'tr_driver_name' => 'Ramesh',
    ]);
    $lrs = [];
    foreach (range(1, $lrCount) as $index) {
        $lr = Invoice::factory()->create([
            'company_id' => $test->company->id,
            'type' => Invoice::TYPE_LR_RECEIPT,
            'invoice_number' => "LR-{$number}-{$index}",
        ]);
        LorryReceiptLrLink::query()->create([
            'company_id' => $test->company->id,
            'lorry_invoice_id' => $lorry->id,
            'lr_invoice_id' => $lr->id,
        ]);
        LrDispatchEntry::query()->updateOrCreate([
            'invoice_id' => $lr->id,
        ], [
            'company_id' => $test->company->id,
            'status' => 'IN_TRANSIT',
        ]);
        $lrs[] = $lr;
    }

    return ['lorry' => $lorry, 'lrs' => $lrs];
}

function liveTrackingDevice($test, int $remoteId = 91): LrTrackingDevice
{
    return LrTrackingDevice::query()->create([
        'company_id' => $test->company->id,
        'traccar_device_id' => $remoteId,
        'unique_id' => "dt_secret_{$remoteId}",
        'label' => 'Ramesh phone',
        'driver_name' => 'Ramesh',
        'status' => 'ACTIVE',
    ]);
}

function liveTrackingPosition(int $remoteId = 91, ?Carbon $time = null): array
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
        'course' => 90,
        'accuracy' => 8,
        'address' => 'Gokul Road, Hubballi, Karnataka',
    ];
}

test('a manager can provision a device and receives setup values without its Traccar database id', function (): void {
    Http::fake([
        'http://traccar.test/api/devices?uniqueId=*' => Http::response([]),
        'http://traccar.test/api/devices' => Http::response(['id' => 91, 'uniqueId' => 'created'], 201),
    ]);

    $response = $this->postJson('api/v1/lr-tracking/devices', [
        'label' => 'Ramesh phone',
        'driver_name' => 'Ramesh',
        'driver_phone' => '9876543210',
    ])->assertCreated()
        ->assertJsonPath('data.label', 'Ramesh phone')
        ->assertJsonPath('data.setup.server_url', 'https://track.example.test')
        ->assertJsonMissingPath('data.traccar_device_id');

    expect($response->json('data.setup.device_id'))->toStartWith('dt_');
    $this->assertDatabaseHas('lr_tracking_devices', ['company_id' => $this->company->id, 'traccar_device_id' => 91]);
    expect(AuditEvent::query()->where('action', 'tracking_device_registered')->exists())->toBeTrue();
});

test('live tracking shows one Lorry with all linked LRs and no secrets or financial fields', function (): void {
    Carbon::setTestNow('2026-12-25 12:00:00');
    ['lorry' => $lorry, 'lrs' => $lrs] = liveTrackingLorry($this, 'TRIP-LIVE', 2);
    $device = liveTrackingDevice($this);
    LrTrackingAssignment::query()->create([
        'company_id' => $this->company->id,
        'device_id' => $device->id,
        'lorry_invoice_id' => $lorry->id,
        'started_by' => $this->user->id,
        'started_at' => now()->subHour(),
    ]);
    Http::fake(['http://traccar.test/api/positions' => Http::response([liveTrackingPosition()])]);

    $this->getJson('api/v1/lr-tracking/live')
        ->assertOk()
        ->assertJsonCount(1, 'data.trips')
        ->assertJsonCount(2, 'data.trips.0.lrs')
        ->assertJsonPath('data.trips.0.id', $lorry->id)
        ->assertJsonPath('data.trips.0.status', 'LIVE')
        ->assertJsonPath('data.trips.0.position.speed_kmh', 92.6)
        ->assertJsonPath('data.trips.0.position.address', 'Gokul Road, Hubballi, Karnataka')
        ->assertJsonPath('data.summary.live', 1)
        ->assertJsonMissingPath('data.trips.0.traccar_device_id')
        ->assertJsonMissingPath('data.trips.0.unique_id')
        ->assertJsonMissingPath('data.trips.0.total');

    $this->getJson("api/v1/lr-tracking/lrs/{$lrs[0]->id}")->assertOk()
        ->assertJsonPath('data.trip.id', $lorry->id)
        ->assertJsonPath('data.lr_id', $lrs[0]->id);
    Carbon::setTestNow();
});

test('tracking start is idempotent and stop releases the device for another trip', function (): void {
    ['lorry' => $lorry] = liveTrackingLorry($this, 'TRIP-START');
    ['lorry' => $second] = liveTrackingLorry($this, 'TRIP-SECOND');
    $device = liveTrackingDevice($this);

    $this->postJson("api/v1/lr-tracking/lorries/{$lorry->id}/start", ['device_id' => $device->id])->assertCreated();
    $this->postJson("api/v1/lr-tracking/lorries/{$lorry->id}/start", ['device_id' => $device->id])->assertCreated();
    expect(LrTrackingAssignment::query()->active()->count())->toBe(1);
    $this->postJson("api/v1/lr-tracking/lorries/{$second->id}/start", ['device_id' => $device->id])
        ->assertUnprocessable()->assertJsonValidationErrors('device_id');

    $this->postJson("api/v1/lr-tracking/lorries/{$lorry->id}/stop")->assertOk();
    $this->postJson("api/v1/lr-tracking/lorries/{$second->id}/start", ['device_id' => $device->id])->assertCreated();
    expect(AuditEvent::query()->whereIn('action', ['tracking_started', 'tracking_stopped'])->count())->toBe(3);
});

test('starting with another phone atomically hands over the Lorry and retains both history assignments', function (): void {
    ['lorry' => $lorry] = liveTrackingLorry($this, 'TRIP-HANDOVER');
    $first = liveTrackingDevice($this, 91);
    $second = liveTrackingDevice($this, 92);
    $this->postJson("api/v1/lr-tracking/lorries/{$lorry->id}/start", ['device_id' => $first->id])->assertCreated();
    $original = LrTrackingAssignment::query()->sole();

    $this->postJson("api/v1/lr-tracking/lorries/{$lorry->id}/start", ['device_id' => $second->id])->assertCreated()
        ->assertJsonPath('data.device.id', $second->id);

    expect($original->fresh()->ended_at)->not->toBeNull()
        ->and($original->fresh()->ended_by)->toBe($this->user->id)
        ->and(LrTrackingAssignment::query()->active()->count())->toBe(1)
        ->and(LrTrackingAssignment::query()->where('lorry_invoice_id', $lorry->id)->count())->toBe(2)
        ->and(LrTrackingAssignment::query()->active()->value('device_id'))->toBe($second->id)
        ->and(AuditEvent::query()->where('action', 'tracking_device_changed')->exists())->toBeTrue();
});

test('phone handover rolls back when the replacement phone is busy on another Lorry', function (): void {
    ['lorry' => $lorry] = liveTrackingLorry($this, 'TRIP-HANDOVER-BUSY');
    ['lorry' => $other] = liveTrackingLorry($this, 'TRIP-HANDOVER-OTHER');
    $first = liveTrackingDevice($this, 91);
    $busy = liveTrackingDevice($this, 92);
    $this->postJson("api/v1/lr-tracking/lorries/{$lorry->id}/start", ['device_id' => $first->id])->assertCreated();
    $this->postJson("api/v1/lr-tracking/lorries/{$other->id}/start", ['device_id' => $busy->id])->assertCreated();

    $this->postJson("api/v1/lr-tracking/lorries/{$lorry->id}/start", ['device_id' => $busy->id])
        ->assertUnprocessable()->assertJsonValidationErrors('device_id');

    expect(LrTrackingAssignment::query()->where('lorry_invoice_id', $lorry->id)->active()->value('device_id'))->toBe($first->id)
        ->and(LrTrackingAssignment::query()->where('lorry_invoice_id', $lorry->id)->count())->toBe(1);
});

test('history is bounded and normalized from the Lorry assignment device', function (): void {
    ['lorry' => $lorry] = liveTrackingLorry($this, 'TRIP-HISTORY');
    $device = liveTrackingDevice($this);
    LrTrackingAssignment::query()->create([
        'company_id' => $this->company->id,
        'device_id' => $device->id,
        'lorry_invoice_id' => $lorry->id,
        'started_at' => now()->subHours(2),
    ]);
    Http::fake(['http://traccar.test/api/positions*' => Http::response([liveTrackingPosition()])]);

    $query = http_build_query(['from' => now()->subHour()->toIso8601String(), 'to' => now()->toIso8601String()]);
    $this->getJson("api/v1/lr-tracking/lorries/{$lorry->id}/history?{$query}")
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.count', 1)
        ->assertJsonPath('data.0.latitude', 15.8497);
    Http::assertSent(fn ($request): bool => str_contains($request->url(), 'deviceId=91')
        && str_contains($request->url(), 'limit=10000'));

    $this->getJson("api/v1/lr-tracking/lorries/{$lorry->id}/history?from=".now()->subDays(8)->toIso8601String())
        ->assertUnprocessable()->assertJsonValidationErrors('from');
});

test('untracked active trips do not require Traccar and stale positions become offline', function (): void {
    Carbon::setTestNow('2026-12-25 12:00:00');
    liveTrackingLorry($this, 'TRIP-UNTRACKED');
    $this->getJson('api/v1/lr-tracking/live')->assertOk()
        ->assertJsonPath('data.trips.0.status', 'UNTRACKED')
        ->assertJsonPath('data.summary.untracked', 1);
    Http::assertNothingSent();

    ['lorry' => $lorry] = liveTrackingLorry($this, 'TRIP-OFFLINE');
    $device = liveTrackingDevice($this, 92);
    LrTrackingAssignment::query()->create([
        'company_id' => $this->company->id, 'device_id' => $device->id,
        'lorry_invoice_id' => $lorry->id, 'started_at' => now()->subDay(),
    ]);
    Http::fake(['http://traccar.test/api/positions' => Http::response([
        liveTrackingPosition(92, now()->subMinutes(20)),
    ])]);
    $this->getJson('api/v1/lr-tracking/live')->assertOk()
        ->assertJsonPath('data.trips.0.status', 'OFFLINE');
    Carbon::setTestNow();
});

test('tracking denies another companys records and a member without tracking abilities', function (): void {
    $otherCompany = Company::factory()->create();
    $otherLorry = Invoice::factory()->create([
        'company_id' => $otherCompany->id,
        'type' => Invoice::TYPE_LORRY_RECEIPT,
    ]);
    $device = liveTrackingDevice($this);
    $this->postJson("api/v1/lr-tracking/lorries/{$otherLorry->id}/start", ['device_id' => $device->id])->assertNotFound();
    $this->getJson("api/v1/lr-tracking/lorries/{$otherLorry->id}/history")->assertNotFound();

    $member = User::factory()->create();
    $member->companies()->attach($this->company->id);
    Sanctum::actingAs($member, ['*']);
    $this->getJson('api/v1/lr-tracking/live')->assertForbidden();
    $this->postJson('api/v1/lr-tracking/devices', ['label' => 'Denied'])->assertForbidden();

    BouncerFacade::scope()->to($this->company->id);
    BouncerFacade::allow($member)->to('lr-receipts:view-transport-tracking', null);
    BouncerFacade::refresh();
    $this->getJson('api/v1/lr-tracking/live')->assertOk();
    $this->getJson('api/v1/lr-tracking/devices')->assertOk()->assertJsonMissingPath('data.0.setup');
    $this->postJson('api/v1/lr-tracking/devices', ['label' => 'Still denied'])->assertForbidden();
});

test('Traccar failures return a safe service error', function (): void {
    ['lorry' => $lorry] = liveTrackingLorry($this, 'TRIP-FAILURE');
    $device = liveTrackingDevice($this);
    LrTrackingAssignment::query()->create([
        'company_id' => $this->company->id, 'device_id' => $device->id,
        'lorry_invoice_id' => $lorry->id, 'started_at' => now(),
    ]);
    Http::fake(['http://traccar.test/api/positions' => Http::response(['secret' => 'do not expose'], 500)]);

    $this->getJson('api/v1/lr-tracking/live')->assertStatus(502)
        ->assertExactJson(['message' => 'The tracking service is unavailable.']);
});

test('tracking migration is repeatable and reversible', function (): void {
    $migration = require base_path('Modules/LrReceipts/database/migrations/2026_12_25_094025_create_lr_tracking_tables.php');
    $migration->up();
    expect(Schema::hasTable('lr_tracking_devices'))->toBeTrue()
        ->and(Schema::hasTable('lr_tracking_assignments'))->toBeTrue();
    $migration->down();
    expect(Schema::hasTable('lr_tracking_devices'))->toBeFalse()
        ->and(Schema::hasTable('lr_tracking_assignments'))->toBeFalse();
    $migration->up();
    expect(Schema::hasTable('lr_tracking_devices'))->toBeTrue();
});

test('connection exceptions become safe service errors', function (): void {
    ['lorry' => $lorry] = liveTrackingLorry($this, 'TRIP-CONNECTION');
    $device = liveTrackingDevice($this);
    LrTrackingAssignment::query()->create([
        'company_id' => $this->company->id, 'device_id' => $device->id,
        'lorry_invoice_id' => $lorry->id, 'started_at' => now(),
    ]);
    Http::fake(fn () => throw new ConnectionException('offline'));

    $this->getJson('api/v1/lr-tracking/live')->assertStatus(502)
        ->assertExactJson(['message' => 'The tracking service is unavailable.']);
});
