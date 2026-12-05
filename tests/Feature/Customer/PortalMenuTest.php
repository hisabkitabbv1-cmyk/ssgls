<?php

namespace Tests\Feature\Customer;

// HisabKitab feature — the portal menu is never filtered: a company on either
// side of the master switch gives its customers the full vanilla portal
// navigation (the transport suite only adds its own entries through module
// registration). Old show_* rows, if any linger, change nothing.

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Contacts\Models\Customer;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    // The navigation menus are registered at boot only when the database
    // already exists; in tests it is migrated after boot, so register here.
    (new AppServiceProvider(app()))->addMenus();

    $customer = Customer::factory()->create();

    Sanctum::actingAs(
        $customer,
        ['*'],
        'customer'
    );
});

test('the portal bootstrap returns the whole menu even with the old hide-switches set', function () {
    $customer = Auth::guard('customer')->user();
    $companyId = $customer->company_id;

    // Stale rows from the previous two-toggle design must not hide anything.
    CompanySetting::setSettings([
        'show_invoices' => 'NO',
        'show_estimates' => 'NO',
        'module_lr_receipts' => 'NO',
    ], $companyId);

    $response = getJson("api/v1/{$customer->company->slug}/customer/bootstrap")
        ->assertOk();

    $titles = collect($response->json('meta.menu'))->pluck('title')->all();

    expect($titles)->toContain('navigation.invoices')
        ->and($titles)->toContain('navigation.estimates')
        ->and($titles)->toContain('navigation.payments');
});
