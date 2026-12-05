<?php

// HisabKitab feature — the super-admin module switches: the Administration →
// Companies page reads and flips a company's module state through these
// endpoints. Only super admins reach them (super-admin middleware).

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;
use function Pest\Laravel\putJson;
use function Tests\enableLrReceiptsModule;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    // The module is installed and enabled on the install; the admin switches
    // decide which company uses it.
    enableLrReceiptsModule();

    Sanctum::actingAs(User::findOrFail(1), ['*']);
});

test('the admin reads a company module state', function () {
    $company = Company::factory()->create();

    // No rows yet: the company inherits the transport side (enabled default).
    getJson('/api/v1/super-admin/companies/'.$company->id.'/modules')
        ->assertOk()
        ->assertJsonPath('data.lr_receipts', true);
});

test('the admin puts a company on the vanilla invoice side', function () {
    $company = Company::factory()->create();

    putJson('/api/v1/super-admin/companies/'.$company->id.'/modules', [
        'lr_receipts' => false,
    ])->assertOk()
        ->assertJsonPath('data.lr_receipts', false);

    // HisabKitab feature — the vanilla side writes nothing else: exact
    // upstream InvoiceShelf behavior is what the code does when the module is
    // opted out, so no show_* document-type settings are stored.
    $this->assertDatabaseHas('company_settings', [
        'company_id' => $company->id,
        'option' => 'module_lr_receipts',
        'value' => 'NO',
    ]);
    $this->assertDatabaseMissing('company_settings', [
        'company_id' => $company->id,
        'option' => 'show_invoices',
    ]);
    $this->assertDatabaseMissing('company_settings', [
        'company_id' => $company->id,
        'option' => 'show_estimates',
    ]);
    $this->assertDatabaseMissing('company_settings', [
        'company_id' => $company->id,
        'option' => 'show_quotations',
    ]);
});

test('the admin puts the company back on the transport side', function () {
    $company = Company::factory()->create();

    CompanySetting::setSettings(['module_lr_receipts' => 'NO'], $company->id);

    putJson('/api/v1/super-admin/companies/'.$company->id.'/modules', [
        'lr_receipts' => true,
    ])->assertOk()
        ->assertJsonPath('data.lr_receipts', true);

    $this->assertDatabaseHas('company_settings', [
        'company_id' => $company->id,
        'option' => 'module_lr_receipts',
        'value' => 'YES',
    ]);
});
