<?php

// HisabKitab feature — the lorry party profiles (Owner / Driver / Broker)
// the challan form auto-fills from. Each profile is (or becomes) a real
// customer, so the statement, the customer page and the pickers all read
// one record.

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Money\Models\Currency;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;
use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function (): void {
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();
    Artisan::call('db:seed', ['--force' => true, '--class' => 'DatabaseSeeder']);
    Artisan::call('db:seed', ['--force' => true, '--class' => 'DemoSeeder']);

    $this->user = User::findOrFail(1);
    $this->company = $this->user->companies()->firstOrFail();
    $this->withHeaders(['company' => $this->company->id]);
    Sanctum::actingAs($this->user, ['*']);
});

function partyProfileRow(string $name): ?object
{
    return DB::table('tr_lorry_party_profiles')->where('name', $name)->first();
}

test('storing a party profile creates the customer behind it', function () {
    postJson('/api/v1/lorry-party-profiles', [
        'type' => 'owner',
        'name' => 'Ramesh Patel',
        'phone' => '9800000000',
        'pan_number' => 'ABCDE1234F',
        'bank_account_no' => '1234567890',
    ])->assertCreated()
        ->assertJsonPath('data.type', 'OWNER')
        ->assertJsonPath('data.name', 'Ramesh Patel');

    $profile = partyProfileRow('Ramesh Patel');

    expect($profile)->not->toBeNull()
        ->and($profile->customer_id)->not->toBeNull()
        ->and($profile->pan_number)->toBe('ABCDE1234F');

    $customer = Customer::find($profile->customer_id);

    expect($customer->name)->toBe('Ramesh Patel')
        ->and($customer->phone)->toBe('9800000000')
        ->and($customer->company_id)->toBe($this->company->id)
        ->and($customer->currency_id)->toBe(Currency::find(1)->id);
});

test('storing a party profile links an existing customer when asked', function () {
    $customer = Customer::factory()->create(['company_id' => $this->company->id]);
    $customerCount = Customer::where('company_id', $this->company->id)->count();

    postJson('/api/v1/lorry-party-profiles', [
        'type' => 'driver',
        'name' => 'Suresh Kumar',
        'customer_id' => $customer->id,
    ])->assertCreated()
        ->assertJsonPath('data.type', 'DRIVER');

    $profile = partyProfileRow('Suresh Kumar');

    expect($profile->customer_id)->toBe($customer->id)
        ->and(Customer::where('company_id', $this->company->id)->count())->toBe($customerCount);
});

test('updating a party profile keeps its single customer', function () {
    $id = postJson('/api/v1/lorry-party-profiles', [
        'type' => 'broker',
        'name' => 'Kiran Shah',
        'phone' => '9800000001',
    ])->assertCreated()
        ->json('data.id');

    putJson("/api/v1/lorry-party-profiles/{$id}", [
        'type' => 'broker',
        'name' => 'Kiran Shah',
        'phone' => '9811111111',
    ])->assertOk()
        ->assertJsonPath('data.phone', '9811111111');

    expect(partyProfileRow('Kiran Shah')->phone)->toBe('9811111111')
        ->and(Customer::where('name', 'Kiran Shah')->count())->toBe(1);
});

test('party profiles cannot be updated across companies', function () {
    $otherCompany = Company::factory()->create();

    $id = DB::table('tr_lorry_party_profiles')->insertGetId([
        'company_id' => $otherCompany->id,
        'type' => 'OWNER',
        'name' => 'Foreign Party',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    putJson("/api/v1/lorry-party-profiles/{$id}", [
        'type' => 'owner',
        'name' => 'Renamed',
    ])->assertNotFound();

    expect(DB::table('tr_lorry_party_profiles')->find($id)->name)->toBe('Foreign Party');
});

test('party profiles validate the party kind and the name', function () {
    postJson('/api/v1/lorry-party-profiles', ['name' => 'No Type'])
        ->assertStatus(422);

    postJson('/api/v1/lorry-party-profiles', ['type' => 'monkey', 'name' => 'Bad Kind'])
        ->assertStatus(422);

    postJson('/api/v1/lorry-party-profiles', ['type' => 'owner'])
        ->assertStatus(422);
});
