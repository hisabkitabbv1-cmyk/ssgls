<?php

namespace Tests\Feature\Customer;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Sales\Models\Invoice;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function (): void {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
    (new AppServiceProvider(app()))->addMenus();

    $this->customer = Customer::factory()->create();
    CompanySetting::setSettings(['module_lr_receipts' => 'YES'], $this->customer->company_id);
    app()->forgetInstance(\App\Support\Modules\ModuleSwitch::CACHE_KEY);
    Sanctum::actingAs($this->customer, ['*'], 'customer');
});

function portalReceipt(Customer $customer, string $type, array $attributes = []): Invoice
{
    return Invoice::factory()->create(array_merge([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
        'type' => $type,
        'status' => Invoice::STATUS_SENT,
    ], $attributes));
}

test('transport dashboard counts customer documents separately and dues only invoice receipts', function (): void {
    portalReceipt($this->customer, Invoice::TYPE_INVOICE_RECEIPT, ['due_amount' => 12500]);
    portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT, ['due_amount' => 9000]);
    portalReceipt($this->customer, Invoice::TYPE_LORRY_RECEIPT, ['due_amount' => 7000]);

    getJson("api/v1/{$this->customer->company->slug}/customer/dashboard")
        ->assertOk()
        ->assertJsonPath('due_amount', 12500)
        ->assertJsonPath('invoice_count', 1)
        ->assertJsonPath('lr_receipt_count', 1)
        ->assertJsonCount(1, 'recentInvoices');
});

test('transport invoice pages expose only invoice receipts', function (): void {
    $receipt = portalReceipt($this->customer, Invoice::TYPE_INVOICE_RECEIPT);
    $lr = portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT);
    $base = "api/v1/{$this->customer->company->slug}/customer";

    getJson("{$base}/invoices")
        ->assertOk()
        ->assertJsonPath('meta.invoiceTotalCount', 1)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $receipt->id);

    getJson("{$base}/invoices/{$receipt->id}")->assertOk();
    getJson("{$base}/invoices/{$lr->id}")->assertNotFound();
});

test('transport LR pages expose only the signed-in customers LR receipts', function (): void {
    $lr = portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT, ['tr_truck_no' => 'GJ01AB1234']);
    $invoiceReceipt = portalReceipt($this->customer, Invoice::TYPE_INVOICE_RECEIPT);
    $base = "api/v1/{$this->customer->company->slug}/customer";

    getJson("{$base}/lr-receipts")
        ->assertOk()
        ->assertJsonPath('meta.lrReceiptTotalCount', 1)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $lr->id)
        ->assertJsonPath('data.0.tr_truck_no', 'GJ01AB1234');

    getJson("{$base}/lr-receipts/{$lr->id}")->assertOk();
    getJson("{$base}/lr-receipts/{$invoiceReceipt->id}")->assertNotFound();
});

test('customer POD upload uses the company POD collection and stays customer scoped', function (): void {
    Storage::fake('local');
    $lr = portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT);
    $base = "api/v1/{$this->customer->company->slug}/customer/lr-receipts/{$lr->id}";

    postJson("{$base}/pod", ['file' => UploadedFile::fake()->image('delivery.jpg')])
        ->assertCreated()
        ->assertJsonPath('data.name', 'delivery.jpg');

    $media = $lr->fresh()->getMedia('proof_of_delivery')->sole();
    expect($media->collection_name)->toBe('proof_of_delivery');

    getJson("{$base}/pod/{$media->id}")->assertOk();
    getJson("api/v1/{$this->customer->company->slug}/customer/lr-receipts/{$lr->id}")
        ->assertOk()
        ->assertJsonPath('data.has_pod', true)
        ->assertJsonPath('data.pod_files.0.id', $media->id);

    $otherCustomer = Customer::factory()->create(['company_id' => $this->customer->company_id]);
    Sanctum::actingAs($otherCustomer, ['*'], 'customer');
    postJson("{$base}/pod", ['file' => UploadedFile::fake()->image('other.jpg')])->assertNotFound();
    getJson("{$base}/pod/{$media->id}")->assertNotFound();
});

test('transport bootstrap labels the portal menu and places LR after invoice receipts', function (): void {
    $response = getJson("api/v1/{$this->customer->company->slug}/customer/bootstrap")->assertOk();

    expect($response->json('meta.transport_mode'))->toBeTrue()
        ->and(collect($response->json('meta.menu'))->pluck('title')->all())->toBe([
            'navigation.dashboard',
            'invoice_receipts.title',
            'lr_receipts.title',
            'quotations.title',
            'navigation.payments',
            'navigation.settings',
        ]);
});
