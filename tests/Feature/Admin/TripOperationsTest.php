<?php

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Receivables\Models\PaymentAllocation;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Modules\LrReceipts\Application\DispatchBoardQuery;
use Modules\LrReceipts\Application\TripFinanceQuery;
use Modules\LrReceipts\Application\TripQuery;
use Modules\LrReceipts\Models\DeliveryEvent;
use Modules\LrReceipts\Models\JourneyLeg;
use Modules\LrReceipts\Models\LorryPartyProfile;
use Modules\LrReceipts\Models\LorryReceiptLrLink;
use Modules\LrReceipts\Models\LrDispatchEntry;
use Modules\LrReceipts\Models\LrDispatchEvent;
use Modules\LrReceipts\Models\LrTrackingAssignment;
use Modules\LrReceipts\Models\LrTrackingDevice;
use Modules\LrReceipts\Models\Trip;
use Modules\LrReceipts\Models\TripStop;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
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
});

function tripOpCustomer($test, string $name): Customer
{
    return Customer::factory()->create(['company_id' => $test->company->id, 'name' => $name]);
}

function tripOpLr($test, Customer $customer, string $number, ?Customer $consignee = null, string $to = 'Bangalore'): Invoice
{
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'customer_id' => $customer->id,
        'consignee_customer_id' => $consignee?->id ?? $customer->id,
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => $number,
        'items' => [InvoiceItem::factory()->raw([
            'name' => 'Consignment', 'quantity' => 1, 'price' => 10000, 'total' => 10000,
            'tr_from_name' => 'Hubli', 'tr_to_name' => $to,
        ])],
    ]))->assertOk();

    return Invoice::query()->where('invoice_number', $number)->firstOrFail();
}

function tripOpVehicle($test, string $number = 'KA25AB1001'): array
{
    return postJson('api/v1/lr-receipts/vehicles', [
        'registration_number' => $number, 'vehicle_type' => 'Truck', 'status' => 'ACTIVE',
    ])->assertCreated()->json('data');
}

function tripOpDriver($test): LorryPartyProfile
{
    return LorryPartyProfile::query()->create([
        'company_id' => $test->company->id, 'type' => 'DRIVER', 'name' => 'Ramesh Driver',
        'phone' => '9876543210', 'licence_no' => 'KA2520260001',
    ]);
}

function tripOpPaidReceipt($test, Invoice $lr): Invoice
{
    $receipt = Invoice::factory()->create([
        'company_id' => $test->company->id,
        'customer_id' => $lr->customer_id,
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'status' => Invoice::STATUS_COMPLETED,
        'paid_status' => Invoice::STATUS_PAID,
        'total' => 10000,
        'due_amount' => 0,
        'base_total' => 10000,
        'base_due_amount' => 0,
    ]);
    InvoiceItem::factory()->create([
        'company_id' => $test->company->id,
        'invoice_id' => $receipt->id,
        'source_lr_invoice_id' => $lr->id,
        'name' => $lr->invoice_number,
        'quantity' => 1,
        'price' => 10000,
        'total' => 10000,
    ]);

    return $receipt;
}

function tripOpPayload(int $vehicleId, array $lrIds, array $overrides = []): array
{
    return array_merge([
        'vehicle_id' => $vehicleId, 'origin_name' => 'Hubli',
        'planned_dispatch_at' => '2026-12-31 08:00:00', 'lr_ids' => $lrIds, 'stops' => [],
    ], $overrides);
}

test('a planned trip supports mixed customers and derives shared physical stops', function (): void {
    $first = tripOpCustomer($this, 'Customer A');
    $second = tripOpCustomer($this, 'Customer B');
    $consignee = tripOpCustomer($this, 'Common Consignee');
    $lr1 = tripOpLr($this, $first, 'TRIP-LR-1', $consignee);
    $lr2 = tripOpLr($this, $first, 'TRIP-LR-2', $consignee);
    $lr3 = tripOpLr($this, $second, 'TRIP-LR-3', null, 'Belagavi');
    $vehicle = tripOpVehicle($this);
    $driver = tripOpDriver($this);

    $response = postJson('api/v1/lr-receipts/trips', tripOpPayload($vehicle['id'], [$lr1->id, $lr2->id, $lr3->id], [
        'driver_profile_id' => $driver->id,
    ]))->assertCreated();

    $tripId = $response->json('data.id');
    expect($response->json('data.stops'))->toHaveCount(2)
        ->and($response->json('data.driver_phone'))->toBe('9876543210')
        ->and($response->json('data.transporter_document_status'))->toBe('NO_LORRY_RECEIPT');
    $this->assertDatabaseHas('lr_trips', ['id' => $tripId, 'status' => 'PLANNED', 'lorry_invoice_id' => null]);
    expect(JourneyLeg::query()->where('trip_id', $tripId)->active()->count())->toBe(3)
        ->and(LrDispatchEntry::query()->where('invoice_id', $lr1->id)->value('status'))->toBe('ASSIGNED')
        ->and(Invoice::query()->where('type', Invoice::TYPE_LORRY_RECEIPT)->count())->toBe(0);
});

test('dispatch moves legs to in transit and starts only the selected phone', function (): void {
    $customer = tripOpCustomer($this, 'Tracking Customer');
    $lr = tripOpLr($this, $customer, 'TRIP-TRACK-1');
    $vehicle = tripOpVehicle($this, 'KA25TRACK1');
    $device = LrTrackingDevice::query()->create([
        'company_id' => $this->company->id, 'traccar_device_id' => 501, 'unique_id' => 'dt_trip_501',
        'label' => 'Trip phone', 'status' => 'ACTIVE',
    ]);
    $trip = postJson('api/v1/lr-receipts/trips', tripOpPayload($vehicle['id'], [$lr->id], [
        'selected_device_id' => $device->id,
    ]))->assertCreated()->json('data');

    postJson("api/v1/lr-receipts/trips/{$trip['id']}/dispatch")->assertOk()->assertJsonPath('data.status', 'DISPATCHED');

    $this->assertDatabaseHas('lr_tracking_assignments', [
        'trip_id' => $trip['id'], 'device_id' => $device->id, 'lorry_invoice_id' => null, 'ended_at' => null,
    ]);
    expect(JourneyLeg::query()->where('trip_id', $trip['id'])->value('status'))->toBe('IN_TRANSIT')
        ->and(LrTrackingAssignment::query()->where('trip_id', $trip['id'])->active()->count())->toBe(1);

    config()->set('services.traccar.api_url', null);
    config()->set('services.traccar.token', null);
    getJson('api/v1/lr-receipts/tracking/live')->assertServiceUnavailable()
        ->assertJsonPath('message', 'The tracking service is unavailable.');
});

test('delivery is independent of pod and does not implicitly finish the trip', function (): void {
    $customer = tripOpCustomer($this, 'Delivery Customer');
    $lr = tripOpLr($this, $customer, 'TRIP-DELIVER-1');
    $vehicle = tripOpVehicle($this, 'KA25DELIV1');
    $trip = postJson('api/v1/lr-receipts/trips', tripOpPayload($vehicle['id'], [$lr->id]))->assertCreated()->json('data');
    postJson("api/v1/lr-receipts/trips/{$trip['id']}/dispatch")->assertOk();
    $leg = JourneyLeg::query()->where('trip_id', $trip['id'])->firstOrFail();

    postJson("api/v1/lr-receipts/journey-legs/{$leg->id}/delivery", [
        'outcome' => 'DELIVERED', 'occurred_at' => now()->toIso8601String(), 'receiver_name' => 'Receiver One',
    ])->assertCreated();

    expect(LrDispatchEntry::query()->where('invoice_id', $lr->id)->value('status'))->toBe('DELIVERED')
        ->and(Trip::query()->find($trip['id'])->status)->toBe('DISPATCHED');
    $this->assertDatabaseCount('lr_pod_reviews', 0);

    postJson("api/v1/lr-receipts/trips/{$trip['id']}/complete")->assertOk()->assertJsonPath('data.status', 'COMPLETED');
    $this->assertDatabaseCount('lr_delivery_events', 1);
    expect(DeliveryEvent::query()->first()->outcome)->toBe('DELIVERED');
});

test('shared stop arrival is single and bulk delivery writes one event per lr', function (): void {
    $customer = tripOpCustomer($this, 'Bulk Customer');
    $consignee = tripOpCustomer($this, 'Bulk Consignee');
    $first = tripOpLr($this, $customer, 'TRIP-BULK-1', $consignee);
    $second = tripOpLr($this, $customer, 'TRIP-BULK-2', $consignee);
    $vehicle = tripOpVehicle($this, 'KA25BULK01');
    $trip = postJson('api/v1/lr-receipts/trips', tripOpPayload($vehicle['id'], [$first->id, $second->id]))->assertCreated()->json('data');
    postJson("api/v1/lr-receipts/trips/{$trip['id']}/dispatch")->assertOk();
    $stopId = $trip['stops'][0]['id'];

    postJson("api/v1/lr-receipts/stops/{$stopId}/arrive")->assertOk();
    $arrivedAt = TripStop::query()->find($stopId)->arrived_at;
    postJson("api/v1/lr-receipts/stops/{$stopId}/arrive")->assertOk();
    expect(TripStop::query()->find($stopId)->arrived_at->equalTo($arrivedAt))->toBeTrue();

    postJson("api/v1/lr-receipts/stops/{$stopId}/deliver", [
        'lr_ids' => [$first->id, $second->id], 'outcome' => 'DELIVERED',
        'occurred_at' => now()->toIso8601String(), 'receiver_name' => 'Shared Receiver',
    ])->assertOk();

    expect(DeliveryEvent::query()->where('trip_stop_id', $stopId)->count())->toBe(2)
        ->and(DeliveryEvent::query()->where('trip_stop_id', $stopId)->pluck('lr_invoice_id')->sort()->values()->all())
        ->toBe(collect([$first->id, $second->id])->sort()->values()->all());
    $this->assertDatabaseHas('lr_trip_stops', ['id' => $stopId, 'status' => 'COMPLETED']);
});

test('exception outcomes require a reason and retain independent finance state', function (): void {
    $customer = tripOpCustomer($this, 'Exception Customer');
    $lr = tripOpLr($this, $customer, 'TRIP-EXC-1');
    $vehicle = tripOpVehicle($this, 'KA25EXC001');
    $trip = postJson('api/v1/lr-receipts/trips', tripOpPayload($vehicle['id'], [$lr->id]))->assertCreated()->json('data');
    postJson("api/v1/lr-receipts/trips/{$trip['id']}/dispatch")->assertOk();
    $leg = JourneyLeg::query()->where('trip_id', $trip['id'])->firstOrFail();

    postJson("api/v1/lr-receipts/journey-legs/{$leg->id}/exception", [
        'outcome' => 'UNDELIVERED', 'occurred_at' => now()->toIso8601String(),
    ])->assertUnprocessable()->assertJsonValidationErrors(['reason']);

    postJson("api/v1/lr-receipts/journey-legs/{$leg->id}/exception", [
        'outcome' => 'UNDELIVERED', 'occurred_at' => now()->toIso8601String(),
        'reason' => 'Consignee closed', 'notes' => 'Retry tomorrow',
    ])->assertCreated();
    expect(LrDispatchEntry::query()->where('invoice_id', $lr->id)->value('status'))->toBe('UNDELIVERED');
    $this->assertDatabaseCount('lr_pod_reviews', 0);
});

test('a transfer preserves both legs and permits historical lorry receipt links on each trip', function (): void {
    $customer = tripOpCustomer($this, 'Transfer Customer');
    $lr = tripOpLr($this, $customer, 'TRIP-XFER-1');
    $firstVehicle = tripOpVehicle($this, 'KA25XFER01');
    $firstTrip = postJson('api/v1/lr-receipts/trips', tripOpPayload($firstVehicle['id'], [$lr->id], [
        'stops' => [[
            'stop_type' => 'TRANSFER', 'destination_name' => 'Hubballi Transfer', 'lr_ids' => [$lr->id],
        ]],
    ]))->assertCreated()->json('data');
    postJson("api/v1/lr-receipts/trips/{$firstTrip['id']}/dispatch")->assertOk();

    postJson("api/v1/lr-receipts/lrs/{$lr->id}/transfers", ['reason' => 'Cross dock'])->assertOk();
    expect(LrDispatchEntry::query()->where('invoice_id', $lr->id)->value('status'))->toBe('AWAITING_TRANSFER');

    $secondVehicle = tripOpVehicle($this, 'KA25XFER02');
    $secondTrip = postJson('api/v1/lr-receipts/trips', tripOpPayload($secondVehicle['id'], [$lr->id]))->assertCreated()->json('data');
    postJson("api/v1/lr-receipts/trips/{$secondTrip['id']}/dispatch")->assertOk();

    expect(JourneyLeg::query()->where('lr_invoice_id', $lr->id)->count())->toBe(2)
        ->and(JourneyLeg::query()->where('lr_invoice_id', $lr->id)->active()->value('trip_id'))->toBe($secondTrip['id'])
        ->and(JourneyLeg::query()->where('lr_invoice_id', $lr->id)->oldest('id')->value('status'))->toBe('TRANSFERRED');

    foreach ([$firstTrip, $secondTrip] as $trip) {
        postJson('api/v1/invoices', Invoice::factory()->raw([
            'customer_id' => $customer->id,
            'type' => Invoice::TYPE_LORRY_RECEIPT,
            'template_name' => 'lorry_receipt',
            'invoice_number' => 'LW-TRIP-'.$trip['id'],
            'tr_received_no_bilties' => $lr->invoice_number,
            'lr_trip_id' => $trip['id'],
            'items' => [],
        ]))->assertOk();
    }
    $this->assertDatabaseCount('lorry_receipt_lr_links', 2);
    expect(Trip::query()->whereNotNull('lorry_invoice_id')->count())->toBe(2);
});

test('invoice receipts consolidate one customer and reject another customers lr', function (): void {
    $first = tripOpCustomer($this, 'Billing A');
    $second = tripOpCustomer($this, 'Billing B');
    $a1 = tripOpLr($this, $first, 'BILL-A-1');
    $a2 = tripOpLr($this, $first, 'BILL-A-2');
    $b1 = tripOpLr($this, $second, 'BILL-B-1');
    $line = fn (Invoice $lr): array => InvoiceItem::factory()->raw([
        'name' => $lr->invoice_number, 'quantity' => 1, 'price' => 10000, 'total' => 10000,
        'tr_consignment_number' => $lr->invoice_number,
    ]);

    postJson('api/v1/invoices', Invoice::factory()->raw([
        'customer_id' => $first->id, 'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt', 'items' => [$line($a1), $line($b1)],
    ]))->assertUnprocessable()->assertJsonValidationErrors(['items.1.tr_consignment_number']);

    postJson('api/v1/invoices', Invoice::factory()->raw([
        'customer_id' => $first->id, 'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt', 'items' => [$line($a1), $line($a2)],
    ]))->assertOk();
    expect(InvoiceItem::query()->whereIn('source_lr_invoice_id', [$a1->id, $a2->id])->count())->toBe(2);
});

test('empty trips are listed', function (): void {
    $vehicle = tripOpVehicle($this, 'KA25EMPTY1');
    $trip = postJson('api/v1/lr-receipts/trips', tripOpPayload($vehicle['id'], []))->assertCreated()->json('data');
    $this->getJson('api/v1/lr-receipts/trips')->assertOk()->assertJsonFragment(['id' => $trip['id']]);
});

test('trip status tabs use ten record server pages', function (): void {
    foreach (range(1, 11) as $index) {
        Trip::query()->create([
            'company_id' => $this->company->id,
            'trip_number' => sprintf('PAGE-TRIP-%02d', $index),
            'status' => Trip::DISPATCHED,
            'origin_name' => 'Hubli',
            'planned_dispatch_at' => now(),
        ]);
    }
    Trip::query()->create([
        'company_id' => $this->company->id, 'trip_number' => 'PAGE-TRIP-COMPLETED',
        'status' => Trip::COMPLETED, 'origin_name' => 'Hubli', 'planned_dispatch_at' => now(),
    ]);

    getJson('api/v1/lr-receipts/trips?status=DISPATCHED&per_page=10')->assertOk()
        ->assertJsonCount(10, 'data')->assertJsonPath('meta.total', 11)->assertJsonPath('meta.last_page', 2);
    getJson('api/v1/lr-receipts/trips?status=DISPATCHED&per_page=10&page=2')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('meta.current_page', 2);
    getJson('api/v1/lr-receipts/trips?status=COMPLETED&per_page=10')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.trip_number', 'PAGE-TRIP-COMPLETED');
    getJson('api/v1/lr-receipts/trips?per_page=10')->assertOk()->assertJsonPath('meta.total', 12);
});

test('trip index limits records to the selected planned dispatch period', function (): void {
    foreach ([
        ['trip_number' => 'PERIOD-TRIP-IN', 'planned_dispatch_at' => '2026-12-15 08:00:00'],
        ['trip_number' => 'PERIOD-TRIP-OUT', 'planned_dispatch_at' => '2027-01-15 08:00:00'],
        ['trip_number' => 'PERIOD-TRIP-UNSCHEDULED', 'planned_dispatch_at' => null],
    ] as $attributes) {
        Trip::query()->create(array_merge([
            'company_id' => $this->company->id, 'status' => Trip::PLANNED, 'origin_name' => 'Hubli',
        ], $attributes));
    }

    getJson('api/v1/lr-receipts/trips?from_date=2026-12-01&to_date=2026-12-31')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.trip_number', 'PERIOD-TRIP-IN')
        ->assertJsonPath('meta.total', 1)->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.period.from', '2026-12-01')->assertJsonPath('meta.period.to', '2026-12-31');
    getJson('api/v1/lr-receipts/trips?from_date=2026-12-31&to_date=2026-12-01')
        ->assertUnprocessable()->assertJsonValidationErrors(['to_date']);
});

test('trip index sorts every displayed database column and rejects unsafe sort input', function (): void {
    $firstVehicle = tripOpVehicle($this, 'KA25ZZ0001');
    $secondVehicle = tripOpVehicle($this, 'KA25AA0001');
    $first = postJson('api/v1/lr-receipts/trips', tripOpPayload($firstVehicle['id'], [], [
        'origin_name' => 'Pune', 'planned_dispatch_at' => '2026-12-02 08:00:00',
    ]))->assertCreated()->json('data');
    $second = postJson('api/v1/lr-receipts/trips', tripOpPayload($secondVehicle['id'], [], [
        'origin_name' => 'Hubli', 'planned_dispatch_at' => '2026-12-01 08:00:00',
    ]))->assertCreated()->json('data');

    Trip::query()->whereKey($first['id'])->update([
        'trip_number' => 'TRIP-200', 'driver_name' => 'Zebra Driver', 'status' => 'PLANNED',
    ]);
    Trip::query()->whereKey($second['id'])->update([
        'trip_number' => 'TRIP-100', 'driver_name' => 'Ash Driver', 'status' => 'DISPATCHED',
    ]);

    foreach (array_keys(TripQuery::SORT_FIELDS) as $field) {
        $ascending = getJson("api/v1/lr-receipts/trips?orderByField={$field}&orderBy=asc")->assertOk()->json('data');
        $descending = getJson("api/v1/lr-receipts/trips?orderByField={$field}&orderBy=desc")->assertOk()->json('data');
        expect(array_column($ascending, 'id'))->toBe([$second['id'], $first['id']], "Ascending {$field}")
            ->and(array_column($descending, 'id'))->toBe([$first['id'], $second['id']], "Descending {$field}");
    }

    getJson('api/v1/lr-receipts/trips?orderByField=trip_number&orderBy=asc&per_page=1&page=2')->assertOk()
        ->assertJsonPath('data.0.id', $first['id'])->assertJsonPath('meta.current_page', 2)->assertJsonPath('meta.total', 2);
    getJson('api/v1/lr-receipts/trips?search=Hubli&orderByField=trip_number&orderBy=asc')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $second['id']);
    getJson('api/v1/lr-receipts/trips?orderByField=trip_number%3BDROP%20TABLE%20lr_trips&orderBy=asc')
        ->assertUnprocessable()->assertJsonValidationErrors(['orderByField']);
    getJson('api/v1/lr-receipts/trips?orderByField=trip_number&orderBy=sideways')
        ->assertUnprocessable()->assertJsonValidationErrors(['orderBy']);
});

test('dispatch board sorts direct columns without changing period counters', function (): void {
    $customer = tripOpCustomer($this, 'Sort Customer');
    $first = tripOpLr($this, $customer, 'SORT-LR-200');
    $second = tripOpLr($this, $customer, 'SORT-LR-100');
    $first->forceFill(['invoice_date' => '2026-12-02'])->save();
    $second->forceFill(['invoice_date' => '2026-12-01'])->save();
    LrDispatchEntry::query()->where('invoice_id', $first->id)->update(['status' => 'UNDELIVERED']);

    foreach (['invoice_date', 'invoice_number', 'dispatch_status'] as $field) {
        $ascending = getJson("api/v1/lr-receipts/dispatch/board?orderByField={$field}&orderBy=asc")->assertOk();
        $descending = getJson("api/v1/lr-receipts/dispatch/board?orderByField={$field}&orderBy=desc")->assertOk();
        expect(array_column($ascending->json('data'), 'id'))->toBe([$second->id, $first->id], "Ascending {$field}")
            ->and(array_column($descending->json('data'), 'id'))->toBe([$first->id, $second->id], "Descending {$field}")
            ->and($ascending->json('meta.summary.open'))->toBe(2)
            ->and($ascending->json('meta.summary.unassigned'))->toBe(1);
    }

    getJson('api/v1/lr-receipts/dispatch/board?orderByField=invoice_number&orderBy=asc&per_page=1&page=2')->assertOk()
        ->assertJsonPath('data.0.id', $first->id)->assertJsonPath('meta.current_page', 2)->assertJsonPath('meta.total', 2);
    LrDispatchEntry::query()->whereIn('invoice_id', [$first->id, $second->id])->update(['status' => 'BOOKED']);
    expect(array_column(getJson('api/v1/lr-receipts/dispatch/board?orderByField=dispatch_status&orderBy=asc')->assertOk()->json('data'), 'id'))
        ->toBe([$second->id, $first->id]);

    getJson('api/v1/lr-receipts/dispatch/board?orderByField=current_trip&orderBy=asc')
        ->assertUnprocessable()->assertJsonValidationErrors(['orderByField']);
    getJson('api/v1/lr-receipts/dispatch/board?orderByField=invoice_number&orderBy=sideways')
        ->assertUnprocessable()->assertJsonValidationErrors(['orderBy']);
});

test('dispatch list uses seven record server pages and retains exception filters', function (): void {
    $customer = tripOpCustomer($this, 'POD Queue Customer');
    $states = ['BOOKED', 'UNDELIVERED', 'BOOKED', 'RETURNED', 'BOOKED', 'CANCELLED', 'BOOKED', 'DELIVERED', 'BOOKED', 'AWAITING_TRANSFER', 'BOOKED'];
    foreach ($states as $index => $status) {
        $lr = tripOpLr($this, $customer, sprintf('POD-QUEUE-%02d', $index + 1));
        LrDispatchEntry::query()->where('invoice_id', $lr->id)->update(['status' => $status]);
    }

    getJson('api/v1/lr-receipts/dispatch/board?include_closed=1&all_dates=1&per_page=7')->assertOk()
        ->assertJsonCount(7, 'data')->assertJsonPath('meta.total', 11)->assertJsonPath('meta.last_page', 2);
    getJson('api/v1/lr-receipts/dispatch/board?include_closed=1&all_dates=1&per_page=7&page=2')->assertOk()
        ->assertJsonCount(4, 'data')->assertJsonPath('meta.current_page', 2);
    $exceptions = getJson('api/v1/lr-receipts/dispatch/board?exceptions=1&include_closed=1&all_dates=1&per_page=7')
        ->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('meta.total', 3)->json('data');
    expect(array_column($exceptions, 'status'))->each->toBeIn(['UNDELIVERED', 'RETURNED', 'CANCELLED']);
    getJson('api/v1/lr-receipts/dispatch/board?exceptions=1&include_closed=1&all_dates=1&per_page=1&page=2')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.current_page', 2)->assertJsonPath('meta.total', 3);
    getJson('api/v1/lr-receipts/dispatch/board?exceptions=invalid')->assertUnprocessable()
        ->assertJsonValidationErrors(['exceptions']);
});

test('dispatch board retains every existing filter through validated requests', function (): void {
    $customer = tripOpCustomer($this, 'Filter Customer');
    $otherCustomer = tripOpCustomer($this, 'Other Filter Customer');
    $matching = tripOpLr($this, $customer, 'FILTER-ONE', null, 'Belagavi');
    $other = tripOpLr($this, $otherCustomer, 'FILTER-TWO', null, 'Bangalore');
    $matching->forceFill(['invoice_date' => now()->toDateString()])->save();
    $other->forceFill(['invoice_date' => now()->toDateString()])->save();
    $vehicle = tripOpVehicle($this, 'KA25FILTER');
    $trip = postJson('api/v1/lr-receipts/trips', tripOpPayload($vehicle['id'], [$matching->id]))->assertCreated()->json('data');

    getJson("api/v1/lr-receipts/dispatch/board?search=FILTER-ONE&dispatch_status=BOOKED&vehicle=KA25FILTER&route=Belagavi&trip_id={$trip['id']}&pod_status=MISSING&customer_id={$customer->id}")
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $matching->id)
        ->assertJsonMissing(['number' => 'FILTER-TWO']);
    getJson('api/v1/lr-receipts/dispatch/board?route=Bangalore')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $other->id);
    getJson('api/v1/lr-receipts/dispatch/board?pod_status=PENDING')->assertOk()->assertJsonCount(0, 'data');
    getJson('api/v1/lr-receipts/dispatch/board?dispatch_status=ASSIGNED')
        ->assertUnprocessable()->assertJsonValidationErrors(['dispatch_status']);
});

test('dispatch board limits cards and counters to the selected period', function (): void {
    $customer = tripOpCustomer($this, 'Period Customer');
    $current = tripOpLr($this, $customer, 'CURRENT-PERIOD-LR');
    $current->forceFill(['invoice_date' => now()->toDateString()])->save();
    $old = tripOpLr($this, $customer, 'OLD-PERIOD-LR');
    $old->forceFill(['invoice_date' => '2020-01-15'])->save();

    $this->getJson('api/v1/lr-receipts/dispatch/board')->assertOk()
        ->assertJsonFragment(['number' => 'CURRENT-PERIOD-LR'])
        ->assertJsonMissing(['number' => 'OLD-PERIOD-LR'])
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.summary.open', 1)
        ->assertJsonPath('meta.summary.unassigned', 1);

    $this->getJson('api/v1/lr-receipts/dispatch/board?from_date=2020-01-01&to_date=2020-12-31')->assertOk()
        ->assertJsonFragment(['number' => 'OLD-PERIOD-LR'])
        ->assertJsonMissing(['number' => 'CURRENT-PERIOD-LR'])
        ->assertJsonPath('meta.period.from', '2020-01-01')
        ->assertJsonPath('meta.period.to', '2020-12-31')
        ->assertJsonPath('meta.summary.open', 1)
        ->assertJsonPath('meta.summary.unassigned', 1);

    $this->getJson('api/v1/lr-receipts/dispatch/board?all_dates=1')->assertOk()
        ->assertJsonFragment(['number' => 'OLD-PERIOD-LR'])
        ->assertJsonFragment(['number' => 'CURRENT-PERIOD-LR'])
        ->assertJsonPath('meta.period', null)
        ->assertJsonPath('meta.summary.open', 2);

    $this->getJson('api/v1/lr-receipts/dispatch/board?from_date=2020-12-31&to_date=2020-01-01')
        ->assertUnprocessable()->assertJsonValidationErrors(['to_date']);
});

test('trip profit and loss uses actual cash receipts and waits for the first receipt', function (): void {
    $customer = tripOpCustomer($this, 'Cash Finance Customer');
    $lr = tripOpLr($this, $customer, 'CASH-FINANCE-LR');
    $vehicle = tripOpVehicle($this, 'KA25CASH01');
    $created = postJson('api/v1/lr-receipts/trips', tripOpPayload($vehicle['id'], [$lr->id]))->assertCreated()->json('data');
    $trip = Trip::query()->findOrFail($created['id']);
    $receipt = tripOpPaidReceipt($this, $lr);
    $query = app(TripFinanceQuery::class);

    $unpaid = $query->detail($trip);
    expect($unpaid['profit_loss']['payment_received'])->toBe(0)
        ->and($unpaid['profit_loss']['contribution'])->toBeNull();

    $payment = Payment::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $customer->id,
    ]);
    $allocation = PaymentAllocation::factory()->create([
        'company_id' => $this->company->id,
        'payment_id' => $payment->id,
        'invoice_id' => $receipt->id,
        'amount' => 7000,
        'base_amount' => 7000,
        'tds_amount' => 2000,
        'base_tds_amount' => 2000,
        'other_deduction_amount' => 1000,
        'base_other_deduction_amount' => 1000,
    ]);

    $partial = $query->detail($trip->fresh());
    expect($partial['profit_loss']['payment_received'])->toBe(7000)
        ->and($partial['customer_payments'][0]['total_settled'])->toBe(10000)
        ->and($partial['profit_loss']['contribution'])->toBe(7000 - $partial['profit_loss']['lorry_charges']);

    $allocation->forceFill(['amount' => 0, 'base_amount' => 0, 'tds_amount' => 10000, 'base_tds_amount' => 10000, 'other_deduction_amount' => 0, 'base_other_deduction_amount' => 0])->save();
    $deductionOnly = $query->detail($trip->fresh());
    expect($deductionOnly['profit_loss']['payment_received'])->toBe(0)
        ->and($deductionOnly['profit_loss']['contribution'])->toBeNull();
});

test('AI board attention reads current facts without synchronizing dispatch history', function (): void {
    $customer = tripOpCustomer($this, 'AI Attention Customer');
    $lr = tripOpLr($this, $customer, 'AI-ATTENTION-LR');
    $lr->forceFill(['tr_pod_required' => true])->save();
    $eventCount = LrDispatchEvent::query()->count();

    $result = app(DispatchBoardQuery::class)->index($this->company->id, [
        'search' => 'AI-ATTENTION-LR', 'attention_only' => true, 'include_closed' => true,
    ], null);
    $card = $result['cards']->firstWhere('id', $lr->id);

    expect($result['paginator']->total())->toBe(1)
        ->and($card['flags'])->toContain('unassigned', 'pod_missing')
        ->and($card['needs_attention'])->toBeTrue()
        ->and(LrDispatchEntry::query()->where('invoice_id', $lr->id)->value('status'))->toBe('BOOKED')
        ->and(LrDispatchEvent::query()->count())->toBe($eventCount);
});

test('company opt out closes the new operations api', function (): void {
    CompanySetting::setSettings(['module_lr_receipts' => 'NO'], $this->company->id);
    $this->getJson('api/v1/lr-receipts/dispatch/board')->assertForbidden();
});

test('operational board handles string due dates from persisted invoice receipts', function (): void {
    $customer = tripOpCustomer($this, 'Board Billing Customer');
    $lr = tripOpLr($this, $customer, 'TRIP-BOARD-BILL');
    $lr->forceFill(['invoice_date' => now()->toDateString()])->save();
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'customer_id' => $customer->id,
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'due_date' => '2020-01-31',
        'items' => [InvoiceItem::factory()->raw([
            'name' => $lr->invoice_number, 'quantity' => 1, 'price' => 10000, 'total' => 10000,
            'tr_consignment_number' => $lr->invoice_number,
        ])],
    ]))->assertOk();

    $card = collect(getJson('api/v1/lr-receipts/dispatch/board')->assertOk()->json('data'))
        ->firstWhere('id', $lr->id);
    expect($card['billing_overdue'])->toBeTrue()
        ->and($card['billing_status'])->toBe('DUE');
});

test('legacy lorry records backfill once into trips and retain tracking history', function (): void {
    $customer = tripOpCustomer($this, 'Migration Customer');
    $lr = tripOpLr($this, $customer, 'MIG-LR-1');
    LrDispatchEntry::query()->where('invoice_id', $lr->id)->update(['status' => 'IN_TRANSIT']);
    $lorry = Invoice::factory()->create([
        'company_id' => $this->company->id, 'customer_id' => $customer->id,
        'type' => Invoice::TYPE_LORRY_RECEIPT, 'invoice_number' => 'MIG-LW-1', 'tr_lorry_no' => 'KA25MIG001',
    ]);
    LorryReceiptLrLink::query()->create([
        'company_id' => $this->company->id, 'lorry_invoice_id' => $lorry->id, 'lr_invoice_id' => $lr->id,
    ]);
    $device = LrTrackingDevice::query()->create([
        'company_id' => $this->company->id, 'traccar_device_id' => 777, 'unique_id' => 'dt_migration_777',
        'label' => 'Legacy phone', 'status' => 'ACTIVE',
    ]);
    $assignment = LrTrackingAssignment::query()->create([
        'company_id' => $this->company->id, 'device_id' => $device->id, 'lorry_invoice_id' => $lorry->id,
        'started_by' => $this->user->id, 'started_at' => now()->subDay(),
    ]);

    Artisan::call('lr-receipts:backfill-trips', ['company' => $this->company->id]);
    $trip = Trip::query()->where('lorry_invoice_id', $lorry->id)->firstOrFail();
    expect($trip->migration_source)->toBe('legacy_lorry_receipt')
        ->and($trip->trip_number)->toBe('MIG-LW-1')
        ->and($trip->legs)->toHaveCount(1)
        ->and($assignment->fresh()->trip_id)->toBe($trip->id);
    $this->assertDatabaseHas('lr_vehicles', ['company_id' => $this->company->id, 'registration_number' => 'KA25MIG001']);

    $trip->forceFill(['trip_number' => 'LEGACY-'.str_pad((string) $lorry->id, 6, '0', STR_PAD_LEFT)])->save();
    Artisan::call('lr-receipts:backfill-trips', ['company' => $this->company->id]);
    expect(Artisan::output())->toContain('"renumbered":1')
        ->and($trip->fresh()->trip_number)->toBe('MIG-LW-1');

    Artisan::call('lr-receipts:backfill-trips', ['company' => $this->company->id]);
    expect(Artisan::output())->toContain('"renumbered":0')
        ->and(Trip::query()->where('lorry_invoice_id', $lorry->id)->count())->toBe(1)
        ->and(JourneyLeg::query()->where('lr_invoice_id', $lr->id)->count())->toBe(1)
        ->and(Invoice::query()->whereKey($lorry->id)->exists())->toBeTrue();
});

test('fully paid legacy lrs are delivered with file-less pod approval and without tracking while mixed trips stay open', function (): void {
    $customer = tripOpCustomer($this, 'Paid Migration Customer');
    $paid = tripOpLr($this, $customer, 'MIG-PAID-LR', null, 'Belagavi');
    $unpaid = tripOpLr($this, $customer, 'MIG-UNPAID-LR', null, 'Dharwad');
    $paid->forceFill(['invoice_date' => '2026-12-26'])->save();
    $unpaid->forceFill(['invoice_date' => '2026-12-25'])->save();
    LrDispatchEntry::query()->whereIn('invoice_id', [$paid->id, $unpaid->id])->update(['status' => 'IN_TRANSIT']);
    tripOpPaidReceipt($this, $paid);
    $lorry = Invoice::factory()->create([
        'company_id' => $this->company->id, 'customer_id' => $customer->id,
        'type' => Invoice::TYPE_LORRY_RECEIPT, 'invoice_number' => 'MIG-PAID-LW',
    ]);
    foreach ([$paid, $unpaid] as $lr) {
        LorryReceiptLrLink::query()->create([
            'company_id' => $this->company->id, 'lorry_invoice_id' => $lorry->id, 'lr_invoice_id' => $lr->id,
        ]);
    }
    $device = LrTrackingDevice::query()->create([
        'company_id' => $this->company->id, 'traccar_device_id' => 778, 'unique_id' => 'dt_migration_778',
        'label' => 'Legacy paid phone', 'status' => 'ACTIVE',
    ]);
    $assignment = LrTrackingAssignment::query()->create([
        'company_id' => $this->company->id, 'device_id' => $device->id, 'lorry_invoice_id' => $lorry->id,
        'started_by' => $this->user->id, 'started_at' => now()->subDay(),
    ]);

    Artisan::call('lr-receipts:backfill-trips', ['company' => $this->company->id]);

    $trip = Trip::query()->where('lorry_invoice_id', $lorry->id)->firstOrFail();
    $paidLeg = JourneyLeg::query()->where('lr_invoice_id', $paid->id)->firstOrFail();
    $unpaidLeg = JourneyLeg::query()->where('lr_invoice_id', $unpaid->id)->firstOrFail();
    expect(Artisan::output())->toContain('"delivered":1')->toContain('"pod_exempt":2')->toContain('"pod_approved":1')->toContain('"tracking_stopped":1')->toContain('"trips_completed":0')
        ->and($paidLeg->status)->toBe(JourneyLeg::DELIVERED)
        ->and($paidLeg->active)->toBeFalse()
        ->and($paidLeg->deliveryEvents)->toHaveCount(1)
        ->and($paidLeg->deliveryEvents->first()->migration_source)->toBe('legacy_fully_paid_receipt')
        ->and($paidLeg->deliveryEvents->first()->actor_id)->toBeNull()
        ->and($paidLeg->destinationStop->fresh()->status)->toBe(TripStop::COMPLETED)
        ->and($unpaidLeg->active)->toBeTrue()
        ->and($unpaidLeg->status)->toBe(JourneyLeg::IN_TRANSIT)
        ->and($paid->fresh()->tr_pod_required)->toBeFalse()
        ->and($unpaid->fresh()->tr_pod_required)->toBeFalse()
        ->and(LrDispatchEntry::query()->where('invoice_id', $paid->id)->value('status'))->toBe('DELIVERED')
        ->and(LrDispatchEntry::query()->where('invoice_id', $unpaid->id)->value('status'))->toBe('IN_TRANSIT')
        ->and($trip->status)->toBe(Trip::DISPATCHED)
        ->and($assignment->fresh()->ended_at)->not->toBeNull();

    getJson('api/v1/lr-receipts/dispatch/board?pod_status=MISSING&include_closed=1&all_dates=1')
        ->assertOk()->assertJsonCount(0, 'data');
    $paidCard = collect(getJson('api/v1/lr-receipts/dispatch/board?search=MIG-PAID-LR&include_closed=1&all_dates=1')
        ->assertOk()->json('data'))->firstWhere('id', $paid->id);
    expect($paidCard['status'])->toBe('DELIVERED')
        ->and($paidCard['board_status'])->toBe('SETTLED')
        ->and($paidCard['current_trip'])->toBeNull()
        ->and($paidCard['associated_trip']['id'])->toBe($trip->id)
        ->and($paidCard['pod_status'])->toBe('APPROVED')
        ->and($paidCard['tracking_status'])->toBeNull();

    tripOpPaidReceipt($this, $unpaid);
    Artisan::call('lr-receipts:backfill-trips', ['company' => $this->company->id]);
    expect(Artisan::output())->toContain('"delivered":1')->toContain('"trips_completed":1')
        ->and($trip->fresh()->status)->toBe(Trip::COMPLETED)
        ->and($unpaidLeg->fresh()->status)->toBe(JourneyLeg::DELIVERED)
        ->and($assignment->fresh()->ended_at)->not->toBeNull();

    Artisan::call('lr-receipts:backfill-trips', ['company' => $this->company->id]);
    expect(Artisan::output())->toContain('"delivered":0')->toContain('"pod_exempt":0')->toContain('"pod_approved":0')->toContain('"tracking_stopped":0')->toContain('"trips_completed":0')
        ->and(DeliveryEvent::query()->whereIn('lr_invoice_id', [$paid->id, $unpaid->id])->count())->toBe(2);
});

test('already delivered paid legacy lrs gain pod exemption without duplicate events', function (): void {
    $customer = tripOpCustomer($this, 'Settled Migration Customer');
    $lr = tripOpLr($this, $customer, 'MIG-SETTLED-LR');
    $lr->forceFill(['invoice_date' => '2026-12-26'])->save();
    LrDispatchEntry::query()->where('invoice_id', $lr->id)->update(['status' => 'SETTLED']);
    tripOpPaidReceipt($this, $lr);
    $lorry = Invoice::factory()->create([
        'company_id' => $this->company->id, 'customer_id' => $customer->id,
        'type' => Invoice::TYPE_LORRY_RECEIPT, 'invoice_number' => 'MIG-SETTLED-LW',
    ]);
    LorryReceiptLrLink::query()->create([
        'company_id' => $this->company->id, 'lorry_invoice_id' => $lorry->id, 'lr_invoice_id' => $lr->id,
    ]);

    Artisan::call('lr-receipts:backfill-trips', ['company' => $this->company->id]);

    $event = DeliveryEvent::query()->where('lr_invoice_id', $lr->id)->firstOrFail();
    expect(Artisan::output())->toContain('"delivered":0')->toContain('"pod_exempt":1')
        ->and($event->migration_source)->toBe('legacy_dispatch_state')
        ->and($lr->fresh()->tr_pod_required)->toBeFalse()
        ->and(Trip::query()->where('lorry_invoice_id', $lorry->id)->value('status'))->toBe(Trip::COMPLETED);

    Artisan::call('lr-receipts:backfill-trips', ['company' => $this->company->id]);
    expect(Artisan::output())->toContain('"delivered":0')->toContain('"pod_exempt":0')
        ->and(DeliveryEvent::query()->where('lr_invoice_id', $lr->id)->count())->toBe(1)
        ->and($event->fresh()->occurred_at->equalTo($event->occurred_at))->toBeTrue();
});

test('paid lrs after the legacy cutoff retain normal pod delivery and tracking rules', function (): void {
    $customer = tripOpCustomer($this, 'Post Cutoff Customer');
    $lr = tripOpLr($this, $customer, 'MIG-POST-CUTOFF-LR');
    $lr->forceFill(['invoice_date' => '2026-12-27'])->save();
    LrDispatchEntry::query()->where('invoice_id', $lr->id)->update(['status' => 'IN_TRANSIT']);
    tripOpPaidReceipt($this, $lr);
    $lorry = Invoice::factory()->create([
        'company_id' => $this->company->id, 'customer_id' => $customer->id,
        'type' => Invoice::TYPE_LORRY_RECEIPT, 'invoice_number' => 'MIG-POST-CUTOFF-LW',
    ]);
    LorryReceiptLrLink::query()->create([
        'company_id' => $this->company->id, 'lorry_invoice_id' => $lorry->id, 'lr_invoice_id' => $lr->id,
    ]);

    Artisan::call('lr-receipts:backfill-trips', ['company' => $this->company->id]);

    $leg = JourneyLeg::query()->where('lr_invoice_id', $lr->id)->firstOrFail();
    $card = getJson('api/v1/lr-receipts/dispatch/board?search=MIG-POST-CUTOFF-LR&include_closed=1&all_dates=1')
        ->assertOk()->json('data.0');
    expect($leg->active)->toBeTrue()
        ->and($lr->fresh()->tr_pod_required)->toBeTrue()
        ->and($card['board_status'])->toBe('SETTLED')
        ->and($card['pod_status'])->toBe('MISSING')
        ->and($card['tracking_status'])->toBe('UNTRACKED');
    getJson('api/v1/lr-receipts/dispatch/board?search=MIG-POST-CUTOFF-LR&dispatch_status=SETTLED&include_closed=1&all_dates=1')
        ->assertOk()->assertJsonCount(1, 'data');
    getJson('api/v1/lr-receipts/dispatch/board?search=MIG-POST-CUTOFF-LR&dispatch_status=IN_TRANSIT&include_closed=1&all_dates=1')
        ->assertOk()->assertJsonCount(0, 'data');
    $this->assertDatabaseMissing('lr_pod_reviews', ['invoice_id' => $lr->id]);
});

test('legacy backfill retains safe fallback numbers for invalid or conflicting challans', function (): void {
    $customer = tripOpCustomer($this, 'Migration Conflict Customer');
    $longLr = tripOpLr($this, $customer, 'MIG-LONG-LR');
    $conflictLr = tripOpLr($this, $customer, 'MIG-CONFLICT-LR');
    $longLorry = Invoice::factory()->create([
        'company_id' => $this->company->id, 'customer_id' => $customer->id,
        'type' => Invoice::TYPE_LORRY_RECEIPT, 'invoice_number' => str_repeat('L', 41),
    ]);
    $conflictLorry = Invoice::factory()->create([
        'company_id' => $this->company->id, 'customer_id' => $customer->id,
        'type' => Invoice::TYPE_LORRY_RECEIPT, 'invoice_number' => 'CHALLAN-IN-USE',
    ]);
    LorryReceiptLrLink::query()->create([
        'company_id' => $this->company->id, 'lorry_invoice_id' => $longLorry->id, 'lr_invoice_id' => $longLr->id,
    ]);
    LorryReceiptLrLink::query()->create([
        'company_id' => $this->company->id, 'lorry_invoice_id' => $conflictLorry->id, 'lr_invoice_id' => $conflictLr->id,
    ]);
    Trip::query()->create([
        'company_id' => $this->company->id, 'trip_number' => 'CHALLAN-IN-USE',
        'status' => Trip::PLANNED, 'origin_name' => 'Hubli',
    ]);

    Artisan::call('lr-receipts:backfill-trips', ['company' => $this->company->id]);

    $fallback = fn (Invoice $lorry): string => 'LEGACY-'.str_pad((string) $lorry->id, 6, '0', STR_PAD_LEFT);
    expect(Artisan::output())->toContain('"number_conflicts":2')
        ->and(Trip::query()->where('lorry_invoice_id', $longLorry->id)->value('trip_number'))->toBe($fallback($longLorry))
        ->and(Trip::query()->where('lorry_invoice_id', $conflictLorry->id)->value('trip_number'))->toBe($fallback($conflictLorry))
        ->and(Trip::query()->where('trip_number', 'CHALLAN-IN-USE')->count())->toBe(1);
});
