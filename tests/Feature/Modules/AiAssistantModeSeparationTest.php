<?php

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Sales\Models\Estimate;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Platform\Modules\Infrastructure\BouncerModuleAuthorization;
use App\Platform\Modules\Infrastructure\EloquentCompanyDataReader;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Support\Facades\Artisan;
use Modules\AiAssistant\Application\AiToolRegistry;
use Modules\AiAssistant\Application\CompanyData\MoneyPresenter;
use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Providers\AiAssistantServiceProvider;
use Silber\Bouncer\BouncerFacade;

use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function () {
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
});

test('bouncer module authorization resolves estimate resource permissions', function () {
    $company = Company::firstOrFail();
    $user = User::factory()->create(['role' => 'user']);
    $user->companies()->attach($company->id);
    $auth = new BouncerModuleAuthorization;

    expect($auth->allows($user->id, $company->id, 'view-estimate', 'estimate'))->toBeFalse();

    BouncerFacade::scope()->to($company->id);
    BouncerFacade::allow($user)->to('view-estimate', Estimate::class);
    BouncerFacade::refresh();

    expect($auth->allows($user->id, $company->id, 'view-estimate', 'estimate'))->toBeTrue();
});

test('company data reader excludes lorry challans from billing stats and searches in transport mode', function () {
    enableLrReceiptsModule();

    $company = Company::firstOrFail();
    $customer = Customer::factory()->create(['company_id' => $company->id]);

    Invoice::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'invoice_number' => 'IR-101',
        'invoice_date' => '2026-08-05',
        'total' => 25000,
    ]);

    Invoice::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'invoice_number' => 'CH-101',
        'invoice_date' => '2026-08-05',
        'total' => 90000,
    ]);

    $reader = new EloquentCompanyDataReader;
    $stats = $reader->companyStats($company->id, '2026-08-01', '2026-08-31');

    expect($stats['invoices'])->toBe(['count' => 1, 'total' => 25000.0])
        ->and(collect($reader->searchInvoices($company->id, null, null, null, 20))->pluck('invoice_number')->all())
        ->toBe(['IR-101']);
});

test('ai tool registry separates invoice tools from transport tools per company switch', function () {
    enableLrReceiptsModule();

    $company = Company::firstOrFail();
    $owner = User::findOrFail($company->owner_id);
    app()->register(AiAssistantServiceProvider::class);
    $registry = app(AiToolRegistry::class);

    $transportTools = collect($registry->schemas($owner->id, $company->id))
        ->pluck('function.name')
        ->all();

    expect($transportTools)->toContain('search_invoice_receipts')
        ->toContain('search_lr_receipts')
        ->toContain('search_lorry_receipts')
        ->toContain('search_quotations')
        ->toContain('get_dispatch_board')
        ->not->toContain('search_invoices')
        ->not->toContain('search_estimates');

    CompanySetting::setSettings(['module_lr_receipts' => 'NO'], $company->id);
    app()->forgetInstance(ModuleSwitch::CACHE_KEY);

    $invoiceTools = collect($registry->schemas($owner->id, $company->id))
        ->pluck('function.name')
        ->all();

    expect($invoiceTools)->toContain('search_invoices')
        ->toContain('search_estimates')
        ->not->toContain('search_invoice_receipts')
        ->not->toContain('search_lr_receipts')
        ->not->toContain('search_lorry_receipts')
        ->not->toContain('search_quotations')
        ->not->toContain('get_dispatch_board');
});

test('sales document reader separates estimates from quotations and finds transport records', function () {
    enableLrReceiptsModule();

    $company = Company::firstOrFail();
    $customer = Customer::factory()->create(['company_id' => $company->id, 'name' => 'Patel Logistics']);

    Estimate::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'estimate_number' => 'EST-9001',
        'template_name' => 'estimate1',
        'total' => 150000,
    ]);

    Estimate::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'estimate_number' => 'QUO-9001',
        'template_name' => 'quotation',
        'tr_quotation_subject' => 'Delhi to Mumbai Freight',
        'tr_validity_days' => 15,
        'total' => 450000,
    ]);

    $lr = Invoice::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'type' => Invoice::TYPE_LR_RECEIPT,
        'invoice_number' => 'LR-501',
        'tr_from_name' => 'Ahmedabad',
        'tr_to_name' => 'Pune',
        'tr_truck_no' => 'GJ01XX1234',
        'total' => 50000,
    ]);

    InvoiceItem::factory()->create([
        'company_id' => $company->id,
        'invoice_id' => $lr->id,
        'tr_from_name' => 'Ahmedabad',
        'tr_to_name' => 'Pune',
    ]);

    $reader = new SalesDocumentReader(new MoneyPresenter);

    expect(collect($reader->searchEstimates($company->id, false, null, null, null, 10))->pluck('number')->all())
        ->toContain('EST-9001')->not->toContain('QUO-9001')
        ->and(collect($reader->searchEstimates($company->id, true, null, null, null, 10))->pluck('number')->all())
        ->toContain('QUO-9001')->not->toContain('EST-9001')
        ->and($reader->findEstimate($company->id, true, 'QUO-9001')['subject'])->toBe('Delhi to Mumbai Freight')
        ->and($reader->findLrReceipt($company->id, 'LR-501')['truck_no'])->toBe('GJ01XX1234');
});
