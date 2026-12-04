<?php

// [Hisabkitabb feature v1] The company's document-type switches: one per kind
// of sales document. Switching one off drops its sidebar entry for every
// member; the purchases side is never filtered, so the supplier payments built
// on challans keep their navigation whatever is switched off.

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    app()->getProvider(AppServiceProvider::class)->addMenus();
});

function documentTypeToggleNames(): array
{
    $user = User::findOrFail(1);

    Sanctum::actingAs($user, ['*']);

    return collect(getJson('/api/v1/bootstrap')->assertOk()->json('main_menu'))
        ->pluck('name')
        ->all();
}

test('every document type is on until the company switches it off', function () {
    expect(documentTypeToggleNames())
        ->toContain('Quotations', 'LR Receipts', 'Invoice Receipts', 'Lorry Receipts')
        ->not->toContain('Estimates', 'Invoices');
});

test('a switched-off document type loses its sidebar entry', function () {
    $company = User::findOrFail(1)->companies()->firstOrFail();

    CompanySetting::setSettings([
        'show_estimates' => 'NO',
        'show_invoices' => 'NO',
        'show_invoice_receipts' => 'NO',
        'show_lr_receipts' => 'NO',
        'show_lorry_receipts' => 'NO',
    ], $company->id);

    $names = documentTypeToggleNames();

    expect($names)
        ->not->toContain('Estimates')
        ->not->toContain('Invoices')
        ->not->toContain('LR Receipts')
        ->not->toContain('Invoice Receipts')
        ->not->toContain('Lorry Receipts');
});

test('the purchases side is never filtered by the document-type switches', function () {
    $company = User::findOrFail(1)->companies()->firstOrFail();

    Sanctum::actingAs(User::findOrFail(1), ['*']);

    CompanySetting::setSettings([
        'show_estimates' => 'NO',
        'show_invoices' => 'NO',
        'show_invoice_receipts' => 'NO',
        'show_lr_receipts' => 'NO',
        'show_lorry_receipts' => 'NO',
    ], $company->id);

    $menu = collect(getJson('/api/v1/bootstrap')->assertOk()->json('main_menu'));

    expect($menu->where('group', 'purchases')->pluck('name')->values()->all())
        ->toContain('Supplier', 'Bill', 'SupplierPayment');
});

test('a document type comes straight back when switched on again', function () {
    $company = User::findOrFail(1)->companies()->firstOrFail();

    CompanySetting::setSettings(['show_lr_receipts' => 'NO'], $company->id);

    expect(documentTypeToggleNames())->not->toContain('LR Receipts');

    CompanySetting::setSettings(['show_lr_receipts' => 'YES'], $company->id);

    expect(documentTypeToggleNames())->toContain('LR Receipts');
});
