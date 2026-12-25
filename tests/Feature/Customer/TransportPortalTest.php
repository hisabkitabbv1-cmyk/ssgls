<?php

namespace Tests\Feature\Customer;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Audit\Models\AuditEvent;
use App\Providers\AppServiceProvider;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\LrReceipts\Application\LrPodService;
use Modules\LrReceipts\Models\LrPodReview;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function (): void {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();
    (new AppServiceProvider(app()))->addMenus();

    $this->customer = Customer::factory()->create();
    CompanySetting::setSettings(['module_lr_receipts' => 'YES'], $this->customer->company_id);
    app()->forgetInstance(ModuleSwitch::CACHE_KEY);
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
    portalReceipt($this->customer, Invoice::TYPE_INVOICE_RECEIPT, ['invoice_date' => '2026-02-10', 'due_amount' => 12500]);
    portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT, ['invoice_date' => '2026-02-10', 'due_amount' => 9000]);
    portalReceipt($this->customer, Invoice::TYPE_LORRY_RECEIPT, ['invoice_date' => '2026-02-10', 'due_amount' => 7000]);

    getJson("api/v1/{$this->customer->company->slug}/customer/dashboard?from_date=2026-01-01&to_date=2026-12-31")
        ->assertOk()
        ->assertJsonPath('due_amount', 12500)
        ->assertJsonPath('invoice_count', 1)
        ->assertJsonPath('due_invoice_count', 1)
        ->assertJsonPath('lr_receipt_count', 1)
        ->assertJsonCount(1, 'recentInvoices')
        ->assertJsonPath('recentInvoices.0.customer.name', $this->customer->name);
});

test('transport dashboard due receipt count excludes settled receipts', function (): void {
    portalReceipt($this->customer, Invoice::TYPE_INVOICE_RECEIPT, ['invoice_date' => '2026-02-10', 'due_amount' => 12500]);
    portalReceipt($this->customer, Invoice::TYPE_INVOICE_RECEIPT, ['invoice_date' => '2026-02-10', 'due_amount' => 0]);

    getJson("api/v1/{$this->customer->company->slug}/customer/dashboard?from_date=2026-01-01&to_date=2026-12-31")
        ->assertOk()
        ->assertJsonPath('due_amount', 12500)
        ->assertJsonPath('invoice_count', 2)
        ->assertJsonPath('due_invoice_count', 1);
});
test('transport dashboard counts invoice and lr receipts within the selected period', function (): void {
    portalReceipt($this->customer, Invoice::TYPE_INVOICE_RECEIPT, ['invoice_date' => '2026-02-10']);
    portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT, ['invoice_date' => '2026-02-11']);
    portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT, [
        'invoice_date' => '2026-02-12',
        'status' => Invoice::STATUS_DRAFT,
    ]);
    portalReceipt($this->customer, Invoice::TYPE_INVOICE, ['invoice_date' => '2026-02-13']);
    portalReceipt($this->customer, Invoice::TYPE_INVOICE_RECEIPT, ['invoice_date' => '2025-12-31']);
    portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT, ['invoice_date' => '2025-12-31']);

    $other = Customer::factory()->create(['company_id' => $this->customer->company_id]);
    portalReceipt($other, Invoice::TYPE_INVOICE_RECEIPT, ['invoice_date' => '2026-02-10']);
    portalReceipt($other, Invoice::TYPE_LR_RECEIPT, ['invoice_date' => '2026-02-11']);

    getJson("api/v1/{$this->customer->company->slug}/customer/dashboard?from_date=2026-01-01&to_date=2026-03-31")
        ->assertOk()
        ->assertJsonPath('invoice_count', 1)
        ->assertJsonPath('lr_receipt_count', 2)
        ->assertJsonPath('chartData.period.from', '2026-01-01')
        ->assertJsonPath('chartData.period.to', '2026-03-31');
});

test('transport dashboard chart counts invoice sales but not transport documents', function (): void {
    $attributes = ['invoice_date' => '2026-02-10'];

    portalReceipt($this->customer, Invoice::TYPE_INVOICE_RECEIPT, $attributes + ['base_total' => 1200]);
    portalReceipt($this->customer, Invoice::TYPE_INVOICE, $attributes + ['base_total' => 500]);
    portalReceipt($this->customer, Invoice::TYPE_CREDIT_NOTE, $attributes + ['base_total' => -200]);
    portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT, $attributes + ['base_total' => 9000]);
    portalReceipt($this->customer, Invoice::TYPE_LORRY_RECEIPT, $attributes + ['base_total' => 7000]);

    $other = Customer::factory()->create(['company_id' => $this->customer->company_id]);
    portalReceipt($other, Invoice::TYPE_INVOICE_RECEIPT, $attributes + ['base_total' => 5000]);

    getJson("api/v1/{$this->customer->company->slug}/customer/dashboard?from_date=2026-01-01&to_date=2026-03-31")
        ->assertOk()
        ->assertJsonPath('chartData.months', ['Jan', 'Feb', 'Mar'])
        ->assertJsonPath('chartData.invoiceTotals', [0, 1500, 0])
        ->assertJsonPath('chartData.salesTotal', 1500)
        ->assertJsonMissingPath('chartData.receiptTotals')
        ->assertJsonMissingPath('chartData.expenseTotals')
        ->assertJsonMissingPath('chartData.netProfit');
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

test('transport LR pages expose all of the signed-in customers LR receipts including drafts', function (): void {
    $this->customer->update(['name' => 'Selected Consignor']);
    $consignee = Customer::factory()->create([
        'company_id' => $this->customer->company_id,
        'name' => 'Selected Consignee',
    ]);
    $lr = portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT, [
        'invoice_date' => '2026-01-15',
        'consignee_customer_id' => $consignee->id,
        'tr_eway_bill_no' => 'ewb-123456789',
        'tr_truck_no' => 'gj01ab1234',
        'tr_from_name' => 'hubli',
        'tr_to_name' => 'bangalore',
        'tr_delivery_at' => 'warehouse dock',
        'tr_description_goods' => 'machine parts',
        'tr_party_invoice_no' => 'party-inv-42',
        'tr_consignor_gst' => '29abncs1234f1z5',
        'tr_consignee_gst' => '29abncs5678f1z9',
    ]);
    $draft = portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT, ['status' => Invoice::STATUS_DRAFT]);
    $invoiceReceipt = portalReceipt($this->customer, Invoice::TYPE_INVOICE_RECEIPT);
    $base = "api/v1/{$this->customer->company->slug}/customer";

    getJson("{$base}/lr-receipts")
        ->assertOk()
        ->assertJsonPath('meta.lrReceiptTotalCount', 2)
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment([
            'id' => $lr->id,
            'formatted_invoice_date' => $lr->formattedInvoiceDate,
            'tr_consignee' => 'SELECTED CONSIGNEE',
            'tr_truck_no' => 'GJ01AB1234',
        ])
        ->assertJsonFragment(['id' => $draft->id, 'status' => Invoice::STATUS_DRAFT]);

    getJson("{$base}/lr-receipts/{$lr->id}")
        ->assertOk()
        ->assertJsonPath('data.tr_consignor', 'SELECTED CONSIGNOR')
        ->assertJsonPath('data.tr_consignee', 'SELECTED CONSIGNEE')
        ->assertJsonPath('data.tr_eway_bill_no', 'EWB-123456789')
        ->assertJsonPath('data.tr_truck_no', 'GJ01AB1234')
        ->assertJsonPath('data.tr_from_name', 'HUBLI')
        ->assertJsonPath('data.tr_to_name', 'BANGALORE')
        ->assertJsonPath('data.tr_delivery_at', 'WAREHOUSE DOCK');
    getJson("{$base}/lr-receipts/{$invoiceReceipt->id}")->assertNotFound();

    $legacyConsignee = portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT, [
        'tr_consignee' => 'Legacy Selected Consignee',
    ]);
    $otherConsignor = Customer::factory()->create(['company_id' => $this->customer->company_id]);
    portalReceipt($otherConsignor, Invoice::TYPE_LR_RECEIPT, [
        'consignee_customer_id' => $consignee->id,
    ]);

    getJson("{$base}/lr-receipts?consignee_name=Selected Consignee")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['id' => $lr->id])
        ->assertJsonFragment(['id' => $legacyConsignee->id]);
});

test('customer POD upload uses the company POD collection and stays customer scoped', function (): void {
    Storage::fake('local');
    $lr = portalReceipt($this->customer, Invoice::TYPE_LR_RECEIPT);
    $base = "api/v1/{$this->customer->company->slug}/customer/lr-receipts/{$lr->id}";

    postJson("{$base}/pod", ['file' => UploadedFile::fake()->image('delivery.jpg')])
        ->assertCreated()
        ->assertJsonPath('data.name', 'delivery.jpg')
        ->assertJsonPath('data.status', 'PENDING');

    $media = $lr->fresh()->getMedia('proof_of_delivery')->sole();
    expect($media->collection_name)->toBe('proof_of_delivery')
        ->and(AuditEvent::query()->where('subject_id', $lr->id)->where('action', 'pod_submitted')->value('actor_type'))->toBe('customer');

    getJson("{$base}/pod/{$media->id}")->assertOk();
    getJson("api/v1/{$this->customer->company->slug}/customer/lr-receipts/{$lr->id}")
        ->assertOk()
        ->assertJsonPath('data.has_pod', false)
        ->assertJsonPath('data.has_pending_pod', true)
        ->assertJsonPath('data.pod_files.0.id', $media->id)
        ->assertJsonPath('data.pod_files.0.status', 'PENDING');

    app(LrPodService::class)->review($lr->fresh(), $media->id, 'APPROVED', 1, null);
    expect(AuditEvent::query()->where('subject_id', $lr->id)->where('action', 'pod_approved')->exists())->toBeTrue();

    getJson("api/v1/{$this->customer->company->slug}/customer/lr-receipts/{$lr->id}")
        ->assertOk()
        ->assertJsonPath('data.has_pod', true)
        ->assertJsonPath('data.pod_files.0.status', 'APPROVED');

    $replacement = postJson("{$base}/pod", ['file' => UploadedFile::fake()->image('replacement.jpg')])
        ->assertCreated()
        ->assertJsonPath('data.status', 'PENDING')
        ->json('data');
    expect($lr->fresh()->getMedia('proof_of_delivery')->sole()->id)->toBe($replacement['id'])
        ->and(LrPodReview::query()->where('invoice_id', $lr->id)->count())->toBe(1)
        ->and(LrPodReview::query()->where('invoice_id', $lr->id)->value('status'))->toBe('PENDING');
    getJson("{$base}/pod/{$media->id}")->assertNotFound();
    getJson("api/v1/{$this->customer->company->slug}/customer/lr-receipts/{$lr->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data.pod_files')
        ->assertJsonPath('data.pod_files.0.id', $replacement['id'])
        ->assertJsonPath('data.has_pod', false)
        ->assertJsonPath('data.has_pending_pod', true);
    $media = $lr->fresh()->getMedia('proof_of_delivery')->sole();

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
            'customer_portal.shipment_tracking.menu',
            'quotations.title',
            'navigation.payments',
            'navigation.settings',
        ]);
});
