<?php

namespace Tests\Feature\Customer;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Sales\Models\Invoice;
use App\Support\Modules\ModuleSwitch;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;
use function Tests\enableLrReceiptsModule;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $customer = Customer::factory()->create();

    Sanctum::actingAs(
        $customer,
        ['*'],
        'customer'
    );
});

afterEach(function () {
    Carbon::setTestNow();
});

test('customer dashboard', function () {
    $customer = Auth::guard('customer')->user();

    getJson("api/v1/{$customer->company->slug}/customer/dashboard")
        ->assertOk()
        ->assertJsonCount(0, 'recentLrReceipts');
});

test('transport dashboard lists only the five latest lr receipts for the customer including drafts', function () {
    $customer = Auth::guard('customer')->user();
    $other = Customer::factory()->create(['company_id' => $customer->company_id]);
    $consignee = Customer::factory()->create([
        'company_id' => $customer->company_id,
        'name' => 'Selected Consignee',
    ]);

    enableLrReceiptsModule();
    app()->forgetInstance(ModuleSwitch::CACHE_KEY);
    Schema::table('invoices', function (Blueprint $table): void {
        $table->unsignedInteger('consignee_customer_id')->nullable();
    });

    foreach (range(1, 7) as $number) {
        Invoice::factory()->create([
            'company_id' => $customer->company_id,
            'customer_id' => $customer->id,
            'type' => Invoice::TYPE_LR_RECEIPT,
            'status' => Invoice::STATUS_SENT,
            'invoice_number' => sprintf('LR-%02d', $number),
            'invoice_date' => Carbon::parse('2026-01-01')->addDays($number),
            'created_at' => Carbon::parse('2026-01-01')->addDays($number),
        ]);
    }

    $draft = Invoice::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
        'type' => Invoice::TYPE_LR_RECEIPT,
        'status' => Invoice::STATUS_DRAFT,
        'invoice_number' => 'LR-DRAFT',
        'consignee_customer_id' => $consignee->id,
        'invoice_date' => '2026-02-01',
        'created_at' => '2026-02-01',
    ]);
    Invoice::factory()->create([
        'company_id' => $other->company_id,
        'customer_id' => $other->id,
        'type' => Invoice::TYPE_LR_RECEIPT,
        'status' => Invoice::STATUS_SENT,
        'invoice_number' => 'LR-OTHER',
        'invoice_date' => '2026-02-02',
        'created_at' => '2026-02-02',
    ]);

    $response = getJson("api/v1/{$customer->company->slug}/customer/dashboard?from_date=2026-01-01&to_date=2026-12-31")
        ->assertOk()
        ->assertJsonCount(5, 'recentLrReceipts')
        ->assertJsonPath('recentLrReceipts.0.formatted_invoice_date', $draft->formattedInvoiceDate)
        ->assertJsonPath('recentLrReceipts.0.tr_consignee', 'SELECTED CONSIGNEE')
        ->assertJsonPath('lr_receipt_count', 8);

    expect(collect($response->json('recentLrReceipts'))->pluck('invoice_number')->all())
        ->toBe(['LR-DRAFT', 'LR-07', 'LR-06', 'LR-05', 'LR-04']);
});

test('customer dashboard includes customer names and sales-only chart data for a custom range', function () {
    $customer = Auth::guard('customer')->user();
    $other = Customer::factory()->create(['company_id' => $customer->company_id]);

    Invoice::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
        'invoice_date' => '2026-02-10',
        'base_total' => 1200,
        'status' => Invoice::STATUS_SENT,
    ]);
    Invoice::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
        'invoice_date' => '2026-05-01',
        'base_total' => 999,
    ]);
    Invoice::factory()->create([
        'company_id' => $other->company_id,
        'customer_id' => $other->id,
        'invoice_date' => '2026-02-10',
        'base_total' => 5000,
    ]);

    $response = getJson("api/v1/{$customer->company->slug}/customer/dashboard?from_date=2026-01-01&to_date=2026-03-31")
        ->assertOk()
        ->assertJsonPath('recentInvoices.0.customer.name', $customer->name);

    expect($response->json('chartData'))->toBe([
        'months' => ['Jan', 'Feb', 'Mar'],
        'invoiceTotals' => [0, 1200, 0],
        'salesTotal' => 1200,
        'period' => ['from' => '2026-01-01', 'to' => '2026-03-31', 'granularity' => 'month'],
    ]);
});

test('customer dashboard chart follows current and previous fiscal years without a company header', function () {
    Carbon::setTestNow('2026-06-15');

    $customer = Auth::guard('customer')->user();
    CompanySetting::setSettings(['fiscal_year' => 'calendar_year'], $customer->company_id);

    Invoice::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
        'invoice_date' => '2025-02-10',
        'base_total' => 1500,
    ]);

    getJson("api/v1/{$customer->company->slug}/customer/dashboard")
        ->assertOk()
        ->assertJsonPath('chartData.period.from', '2026-01-01')
        ->assertJsonPath('chartData.period.to', '2026-12-31')
        ->assertJsonPath('chartData.salesTotal', 0);

    getJson("api/v1/{$customer->company->slug}/customer/dashboard?previous_year=1")
        ->assertOk()
        ->assertJsonPath('chartData.period.from', '2025-01-01')
        ->assertJsonPath('chartData.period.to', '2025-12-31')
        ->assertJsonPath('chartData.invoiceTotals.1', 1500)
        ->assertJsonPath('chartData.salesTotal', 1500);
});

test('customer dashboard refuses a reversed chart range', function () {
    $customer = Auth::guard('customer')->user();

    getJson("api/v1/{$customer->company->slug}/customer/dashboard?from_date=2026-03-01&to_date=2026-01-01")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('to_date');
});
