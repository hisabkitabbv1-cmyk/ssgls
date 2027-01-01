<?php

// Hisabkitabb feature v1 — the quotation document kind: an estimate carrying
// the quotation template, a station-per-capacity rate card whose billable
// figures stay at zero, its own number series, its own PDF template, and its
// place beside the plain estimates in the customer portal.

use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Money\Models\Currency;
use App\Domains\Sales\Models\Estimate;
use App\Domains\Sales\Models\EstimateItem;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $user = User::find(1);
    $this->withHeaders([
        'company' => $user->companies()->first()->id,
    ]);
    Sanctum::actingAs($user, ['*']);
});

/**
 * The rate card one quotation carries: one station, rates in every capacity.
 */
function quotationPayload(array $overrides = []): array
{
    $item = EstimateItem::factory()->raw([
        'name' => 'Delhi',
        'quantity' => 1,
        'price' => 0,
        'total' => 0,
        'tax' => 0,
        'tr_station_name' => 'Delhi',
        'tr_rate_9mt' => 900000,
        'tr_rate_10mt' => 950000,
        'tr_rate_12mt' => 1100000,
        'tr_rate_15mt' => 1300000,
        'tr_rate_18mt' => 1500000,
        'tr_rate_24mt' => 1900000,
        'tr_rate_30mt' => 2300000,
    ]);

    // The SPA never sends the sequence fields; they are the server's to give.
    return array_merge(Arr::except(Estimate::factory()->raw(), [
        'sequence_number',
        'customer_sequence_number',
    ]), [
        'template_name' => 'quotation',
        'estimate_number' => 'QTN-000001',
        'tr_quotation_subject' => 'Freight rates for April',
        'tr_validity_days' => 15,
        'tr_payment_terms' => 'Payment within 30 days',
        'tr_delivery_terms' => 'Delivery at destination godown',
        'items' => [$item],
        'taxes' => [],
    ], $overrides);
}

test('a quotation persists its rate card and terms', function () {
    postJson('api/v1/estimates', quotationPayload())
        ->assertStatus(201);

    $quotation = Estimate::query()->where('template_name', 'quotation')->first();

    expect($quotation->tr_quotation_subject)->toBe('Freight rates for April')
        ->and($quotation->tr_validity_days)->toBe(15)
        ->and($quotation->tr_payment_terms)->toBe('Payment within 30 days')
        ->and($quotation->tr_delivery_terms)->toBe('Delivery at destination godown');

    $line = $quotation->items()->first();

    expect($line->tr_station_name)->toBe('Delhi')
        ->and((float) $line->tr_rate_9mt)->toBe(900000.0)
        ->and((float) $line->tr_rate_30mt)->toBe(2300000.0)
        // The rate card is reference prices, never billable amounts.
        ->and($line->price)->toBe(0)
        ->and($line->total)->toBe(0);
});

test('a quotation retains its terms and capacity rates when updated', function () {
    postJson('api/v1/estimates', quotationPayload())->assertStatus(201);
    $quotation = Estimate::query()->where('template_name', 'quotation')->firstOrFail();

    $payload = quotationPayload([
        'tr_quotation_subject' => 'Updated freight rates',
        'tr_validity_days' => 30,
        'tr_payment_terms' => 'Payment within 45 days',
        'tr_delivery_terms' => 'Delivery at the updated destination',
    ]);
    $payload['items'][0]['tr_station_name'] = 'Mumbai';
    $payload['items'][0]['tr_rate_9mt'] = 1000000;
    $payload['items'][0]['tr_rate_30mt'] = 2500000;

    putJson("api/v1/estimates/{$quotation->id}", $payload)->assertOk();

    $quotation->refresh();
    expect($quotation->tr_quotation_subject)->toBe('Updated freight rates')
        ->and($quotation->tr_validity_days)->toBe(30)
        ->and($quotation->tr_payment_terms)->toBe('Payment within 45 days')
        ->and($quotation->tr_delivery_terms)->toBe('Delivery at the updated destination');

    $line = $quotation->items()->firstOrFail();
    expect($line->tr_station_name)->toBe('Mumbai')
        ->and((int) $line->tr_rate_9mt)->toBe(1000000)
        ->and((int) $line->tr_rate_30mt)->toBe(2500000);
});

test('a quotation numbers in its own series', function () {
    postJson('api/v1/estimates', quotationPayload())->assertStatus(201);

    $first = Estimate::query()->where('template_name', 'quotation')->first();

    // The first quotation of the company is sequence 1, the second is 2 —
    // the demo data's plain estimates never enter the quotation series.
    expect($first->sequence_number)->toBe(1);

    postJson('api/v1/estimates', quotationPayload([
        'estimate_number' => 'QTN-000002',
    ]))->assertStatus(201);

    $second = Estimate::query()->where('template_name', 'quotation')
        ->orderByDesc('id')
        ->first();

    expect($second->sequence_number)->toBe(2);
});

test('the same number may exist on an estimate and a quotation', function () {
    Estimate::factory()->create([
        'template_name' => 'estimate1',
        'estimate_number' => 'EST-000001',
    ]);

    postJson('api/v1/estimates', quotationPayload([
        'estimate_number' => 'EST-000001',
    ]))->assertStatus(201);
});

test('the estimates index answers one document kind at a time', function () {
    postJson('api/v1/estimates', quotationPayload())->assertStatus(201);
    Estimate::factory()->count(2)->create([
        'template_name' => 'estimate1',
    ]);

    $estimates = getJson('api/v1/estimates?template_name=&page=1')->assertOk()->json('estimates.data');
    $quotations = getJson('api/v1/estimates?template_name=quotation&page=1')->assertOk()->json('estimates.data');

    expect(collect($estimates)->every(fn ($estimate) => $estimate['template_name'] !== 'quotation'))->toBeTrue()
        ->and(collect($quotations)->every(fn ($estimate) => $estimate['template_name'] === 'quotation'))->toBeTrue();
});

test('a quotation renders its own pdf template with paise converted to Indian-format rupees', function () {
    $inr = Currency::query()->firstOrCreate(['code' => 'INR'], [
        'name' => 'Indian Rupee',
        'symbol' => '₹',
        'precision' => 2,
        'thousand_separator' => ',',
        'decimal_separator' => '.',
        'swap_currency_symbol' => false,
    ]);
    $inr->forceFill([
        'symbol' => '₹',
        'precision' => 2,
        'thousand_separator' => ',',
        'decimal_separator' => '.',
        'swap_currency_symbol' => false,
    ])->save();

    $payload = quotationPayload();
    $payload['items'][0]['tr_rate_9mt'] = 45750922;

    postJson('api/v1/estimates', $payload)->assertStatus(201);

    $quotation = Estimate::query()->where('template_name', 'quotation')->first();
    $quotation->customer->forceFill(['currency_id' => $inr->id])->save();
    $quotation->load('customer.currency');

    getJson('/estimates/pdf/'.$quotation->unique_hash.'?preview=true')
        ->assertOk()
        ->assertSee('4,57,509.22', false)
        ->assertDontSee('457,509.22', false)
        ->assertDontSee('45,750,922.00', false);
});

test('a quotation carries its fields through the resource', function () {
    postJson('api/v1/estimates', quotationPayload())->assertStatus(201);

    $quotation = Estimate::query()->where('template_name', 'quotation')->first();

    $response = getJson("api/v1/estimates/{$quotation->id}")
        ->assertOk()
        ->json('data');

    expect($response['template_name'])->toBe('quotation')
        ->and($response['tr_quotation_subject'])->toBe('Freight rates for April')
        ->and($response['items'][0]['tr_station_name'])->toBe('Delhi')
        ->and($response['items'][0]['tr_rate_15mt'])->toBe(1300000);
});

test('a quotation updates its rate card', function () {
    postJson('api/v1/estimates', quotationPayload())->assertStatus(201);

    $quotation = Estimate::query()->where('template_name', 'quotation')->first();

    putJson("api/v1/estimates/{$quotation->id}", quotationPayload([
        'estimate_number' => 'QTN-000001',
        'tr_quotation_subject' => 'Revised freight rates',
        'items' => [EstimateItem::factory()->raw([
            'name' => 'Mumbai',
            'quantity' => 1,
            'price' => 0,
            'total' => 0,
            'tax' => 0,
            'tr_station_name' => 'Mumbai',
            'tr_rate_9mt' => 1200000,
        ])],
    ]))->assertOk();

    $quotation->refresh();

    expect($quotation->tr_quotation_subject)->toBe('Revised freight rates')
        ->and($quotation->items()->first()->tr_station_name)->toBe('Mumbai');
});

test('a quotation can be sent to its customer', function () {
    Mail::fake();

    postJson('api/v1/estimates', quotationPayload(['status' => 'SENT']))->assertStatus(201);

    $quotation = Estimate::query()->where('template_name', 'quotation')->first();

    $response = postJson("api/v1/estimates/{$quotation->id}/send", [
        'from' => $quotation->customer->email,
        'to' => $quotation->customer->email,
        'subject' => 'Your quotation',
        'body' => 'Please find the rate card attached.',
    ]);

    $response->assertOk();

    $quotation->refresh();

    expect($quotation->status)->toBe('SENT');
});

test('a sent quotation reaches the customer portal', function () {
    $customer = Customer::factory()->create();

    postJson('api/v1/estimates', quotationPayload([
        'customer_id' => $customer->id,
    ]))->assertStatus(201);

    $quotation = Estimate::query()
        ->where('template_name', 'quotation')
        ->where('customer_id', $customer->id)
        ->first();

    // The composer makes every new document a draft; sending it is what
    // puts it in front of the customer.
    postJson("api/v1/estimates/{$quotation->id}/status", ['status' => 'SENT'])
        ->assertOk();

    Sanctum::actingAs($customer, ['*'], 'customer');

    $list = getJson("api/v1/{$customer->company->slug}/customer/estimates?page=1")
        ->assertOk()
        ->json('data');

    expect(collect($list)->pluck('template_name'))->toContain('quotation')
        ->and(collect($list)->first(fn ($estimate) => $estimate['template_name'] === 'quotation')['tr_quotation_subject'])
        ->toBe('Freight rates for April');
});
