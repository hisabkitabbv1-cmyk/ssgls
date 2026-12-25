<?php

use App\Domains\Accounts\Models\User;
use App\Platform\Modules\Models\Module;
use Illuminate\Support\Facades\Artisan;
use InvoiceShelf\Modules\Registry;
use Laravel\Sanctum\Sanctum;
use Silber\Bouncer\BouncerFacade;

use function Pest\Laravel\getJson;
use function Tests\enableLrReceiptsModule;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $user = User::find(1);
    $this->withHeaders([
        'company' => $user->companies()->first()->id,
    ]);
    Sanctum::actingAs($user, ['*']);

    Module::query()->updateOrCreate(
        ['name' => 'SalesTaxUs'],
        ['version' => '1.0.0', 'installed' => true, 'enabled' => true],
    );

    Registry::flush();
});

afterEach(function () {
    Registry::flush();
});

test('bootstrap merges module menu items into main_menu', function () {
    Registry::registerMenu('sales-tax-us', [
        'title' => 'sales_tax_us::menu.title',
        'link' => '/admin/modules/sales-tax-us/settings',
        'icon' => 'CalculatorIcon',
    ]);

    $response = getJson('api/v1/bootstrap')->assertOk();

    $mainMenu = collect($response->json('main_menu'));
    $moduleItem = $mainMenu->firstWhere('name', 'module-sales-tax-us');

    expect($moduleItem)->not->toBeNull();
    expect($moduleItem['link'])->toBe('/admin/modules/sales-tax-us/settings');
    expect($moduleItem['icon'])->toBe('CalculatorIcon');
    expect($moduleItem['group'])->toBe('modules');
});

test('module items support custom group and priority', function () {
    Registry::registerMenu('sales-tax-us', [
        'title' => 'sales_tax_us::menu.title',
        'link' => '/admin/modules/sales-tax-us/settings',
        'icon' => 'CalculatorIcon',
        'group' => 'documents',
        'priority' => 25,
    ]);

    $response = getJson('api/v1/bootstrap')->assertOk();

    $mainMenu = collect($response->json('main_menu'));
    $moduleItem = $mainMenu->firstWhere('name', 'module-sales-tax-us');

    expect($moduleItem['group'])->toBe('documents');
    expect($moduleItem['priority'])->toBe(25);
});

test('bootstrap has no module items when nothing is registered', function () {
    $response = getJson('api/v1/bootstrap')->assertOk();

    $mainMenu = collect($response->json('main_menu'));
    $moduleItems = $mainMenu->filter(fn ($item) => str_starts_with($item['name'], 'module-'));

    expect($moduleItems)->toBeEmpty();
});

test('admin-mode bootstrap does not include module items', function () {
    Registry::registerMenu('sales-tax-us', [
        'title' => 'sales_tax_us::menu.title',
        'link' => '/admin/modules/sales-tax-us/settings',
        'icon' => 'CalculatorIcon',
    ]);

    $response = getJson('api/v1/bootstrap?admin_mode=1');

    $mainMenu = collect($response->json('main_menu'));
    $moduleItems = $mainMenu->filter(fn ($item) => str_starts_with($item['name'] ?? '', 'module-'));

    expect($moduleItems)->toBeEmpty();
});

test('module menu entries with an ability are hidden from users without that ability', function () {
    enableLrReceiptsModule();
    Registry::registerMenu('lr-receipts.dispatch-board', [
        'title' => 'Dispatch Board',
        'link' => '/admin/modules/lr-receipts/dispatch-board',
        'icon' => 'TruckIcon',
        'group' => 'main',
        'priority' => 45,
        'ability' => 'lr-receipts:view-dispatch-board',
    ]);

    $company = User::find(1)->companies()->first();
    $member = User::factory()->create(['role' => 'user']);
    $member->companies()->attach($company->id);
    Sanctum::actingAs($member, ['*']);

    $hiddenMenu = collect(getJson('api/v1/bootstrap')->assertOk()->json('main_menu'));
    expect($hiddenMenu->firstWhere('name', 'module-lr-receipts.dispatch-board'))->toBeNull();

    BouncerFacade::scope()->to($company->id);
    BouncerFacade::allow($member)->to('lr-receipts:view-dispatch-board', null);
    BouncerFacade::refresh();

    $visibleMenu = collect(getJson('api/v1/bootstrap')->assertOk()->json('main_menu'));
    expect($visibleMenu->firstWhere('name', 'module-lr-receipts.dispatch-board'))->not->toBeNull();
});
