<?php

use App\Domains\Accounts\Contracts\AbilityCatalog;
use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Silber\Bouncer\BouncerFacade;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function (): void {
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $this->owner = User::findOrFail(1);
    $this->companyId = (int) $this->owner->companies()->firstOrFail()->id;
    $this->withHeaders(['company' => $this->companyId]);
    Sanctum::actingAs($this->owner, ['*']);
    Storage::fake('local');
});

function actAsTransportMember(array $abilities): User
{
    $member = User::factory()->create(['role' => 'user']);
    $member->companies()->attach(test()->companyId);
    BouncerFacade::scope()->to(test()->companyId);

    foreach ($abilities as $ability) {
        BouncerFacade::allow($member)->to($ability, null);
    }

    BouncerFacade::refresh();
    Sanctum::actingAs($member, ['*']);

    return $member;
}

function grantTransportAbility(User $member, string $ability): void
{
    BouncerFacade::scope()->to(test()->companyId);
    BouncerFacade::allow($member)->to($ability, null);
    BouncerFacade::refresh();
}

function transportDocument(string $type, array $attributes = []): Invoice
{
    $invoice = Invoice::factory()->create([
        'company_id' => test()->companyId,
        'type' => $type,
        'total' => 75000,
        'sub_total' => 75000,
        'due_amount' => 25000,
        ...$attributes,
    ]);

    InvoiceItem::factory()->create([
        'company_id' => test()->companyId,
        'invoice_id' => $invoice->id,
        'price' => 75000,
        'total' => 75000,
        'tr_rate' => 70000,
        'tr_other_charge' => 5000,
    ]);

    return $invoice->fresh('items');
}

test('invoice receipt creation is independent of ordinary invoices and other transport documents', function (): void {
    $lr = transportDocument(Invoice::TYPE_LR_RECEIPT, ['invoice_number' => 'LR-CREATE-PERMISSION']);
    $member = actAsTransportMember(['lr-receipts:create-invoice-receipts']);

    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'customer_id' => $lr->customer_id,
        'items' => [InvoiceItem::factory()->raw([
            'quantity' => 1, 'price' => 10000, 'total' => 10000, 'tr_consignment_number' => 'LR-CREATE-PERMISSION',
        ])],
    ]))->assertOk();

    expect($member->can('createType', [Invoice::class, Invoice::TYPE_INVOICE]))->toBeFalse()
        ->and($member->can('createType', [Invoice::class, Invoice::TYPE_LR_RECEIPT]))->toBeFalse();
});

test('generic invoice permission does not bypass transport document permissions', function (): void {
    transportDocument(Invoice::TYPE_LR_RECEIPT, ['invoice_number' => 'LR-GENERIC-PERMISSION']);
    actAsTransportMember(['create-invoice', 'lr-receipts:create-lr-receipts']);

    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'items' => [InvoiceItem::factory()->raw(['tr_consignment_number' => 'LR-GENERIC-PERMISSION'])],
    ]))->assertForbidden();

    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'items' => [InvoiceItem::factory()->raw(['quantity' => 1, 'price' => 10000, 'total' => 10000])],
    ]))->assertOk();
});

test('each transport document type has its own view permission and tenant boundary', function (): void {
    $lr = transportDocument(Invoice::TYPE_LR_RECEIPT);
    $receipt = transportDocument(Invoice::TYPE_INVOICE_RECEIPT);
    $lorry = transportDocument(Invoice::TYPE_LORRY_RECEIPT);
    actAsTransportMember(['view-invoice', 'lr-receipts:view-lr-receipts']);

    getJson("api/v1/invoices/{$lr->id}")->assertOk();
    getJson("api/v1/invoices/{$receipt->id}")->assertForbidden();
    getJson("api/v1/invoices/{$lorry->id}")->assertForbidden();
    getJson('api/v1/invoices?type=LR_RECEIPT')->assertOk();
    getJson('api/v1/invoices?type=INVOICE_RECEIPT')->assertForbidden();

    $otherCompany = Company::factory()->create();
    $other = Invoice::factory()->create([
        'company_id' => $otherCompany->id,
        'type' => Invoice::TYPE_LR_RECEIPT,
    ]);
    getJson("api/v1/invoices/{$other->id}")->assertForbidden();
});

test('transport revenue fields are removed from document and line item responses', function (): void {
    $lr = transportDocument(Invoice::TYPE_LR_RECEIPT, ['tr_basic_freight' => 70000]);
    $member = actAsTransportMember(['lr-receipts:view-lr-receipts']);

    getJson("api/v1/invoices/{$lr->id}")
        ->assertOk()
        ->assertJsonMissingPath('data.total')
        ->assertJsonMissingPath('data.due_amount')
        ->assertJsonMissingPath('data.tr_basic_freight')
        ->assertJsonMissingPath('data.invoice_pdf_url')
        ->assertJsonMissingPath('data.items.0.price')
        ->assertJsonMissingPath('data.items.0.tr_rate')
        ->assertJsonPath('data.id', $lr->id)
        ->assertJsonPath('data.items.0.id', $lr->items->first()->id);

    grantTransportAbility($member, 'lr-receipts:view-transport-revenue');

    getJson("api/v1/invoices/{$lr->id}")
        ->assertOk()
        ->assertJsonPath('data.total', 75000)
        ->assertJsonPath('data.items.0.tr_rate', 70000);
});

test('revenue costs and profitability are independently visible in related documents', function (): void {
    $lr = transportDocument(Invoice::TYPE_LR_RECEIPT, ['invoice_number' => 'LR-PERMISSIONS']);
    $receipt = postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'customer_id' => $lr->customer_id,
        'items' => [InvoiceItem::factory()->raw([
            'quantity' => 1,
            'price' => 50000,
            'total' => 50000,
            'tr_consignment_number' => 'LR-PERMISSIONS',
        ])],
    ]))->assertOk()->json('data');

    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'tr_received_no_bilties' => 'LR-PERMISSIONS',
        'tr_lorry_no' => 'KA01AB1234',
        'tr_net_amount_payable' => 20000,
        'items' => [],
    ]))->assertOk();
    Invoice::query()->where('type', Invoice::TYPE_LORRY_RECEIPT)
        ->where('tr_received_no_bilties', 'LR-PERMISSIONS')
        ->update(['tr_net_amount_payable' => 20000]);

    $member = actAsTransportMember(['lr-receipts:view-dispatch-board']);
    $response = getJson("api/v1/invoices/{$lr->id}/related-documents")->assertOk();
    expect($response->json('data.invoice_receipts.0.id'))->toBe($receipt['id'])
        ->and($response->json('data.invoice_receipts.0.total'))->toBeNull()
        ->and($response->json('data.lorry_receipts.0.hire_particulars'))->toBeNull()
        ->and($response->json('data.lorry_receipts.0.trip_analysis'))->toBeNull();

    grantTransportAbility($member, 'lr-receipts:view-transport-revenue');
    grantTransportAbility($member, 'lr-receipts:view-transport-costs');
    getJson("api/v1/invoices/{$lr->id}/related-documents")
        ->assertOk()
        ->assertJsonPath('data.invoice_receipts.0.total', $receipt['total'])
        ->assertJsonPath('data.lorry_receipts.0.supplier_cost', 20000)
        ->assertJsonMissingPath('data.lorry_receipts.0.trip_analysis');

    grantTransportAbility($member, 'lr-receipts:view-transport-profitability');
    getJson("api/v1/invoices/{$lr->id}/related-documents")
        ->assertOk()
        ->assertJsonPath('data.lorry_receipts.0.trip_analysis.result', 30000);
});

test('POD upload and review require separate permissions', function (): void {
    $lr = transportDocument(Invoice::TYPE_LR_RECEIPT);
    $member = actAsTransportMember(['lr-receipts:manage-pod']);
    $upload = postJson("api/v1/invoices/{$lr->id}/pod", [
        'file' => UploadedFile::fake()->image('pod.jpg'),
    ])->assertCreated();
    $mediaId = $upload->json('data.id');

    postJson("api/v1/invoices/{$lr->id}/pod/{$mediaId}/review", ['status' => 'APPROVED'])->assertForbidden();

    grantTransportAbility($member, 'lr-receipts:review-pod');
    postJson("api/v1/invoices/{$lr->id}/pod/{$mediaId}/review", ['status' => 'APPROVED'])->assertOk();

    actAsTransportMember(['lr-receipts:review-pod']);
    deleteJson("api/v1/invoices/{$lr->id}/pod/{$mediaId}")->assertForbidden();
});

test('party profiles and consignment lookup enforce their transport abilities', function (): void {
    transportDocument(Invoice::TYPE_LR_RECEIPT, ['invoice_number' => 'LR-LOOKUP']);
    $member = actAsTransportMember(['lr-receipts:view-party-profiles']);

    getJson('api/v1/lorry-party-profiles')->assertOk();
    postJson('api/v1/lorry-party-profiles', ['type' => 'owner', 'name' => 'Owner'])->assertForbidden();
    getJson('api/v1/consignments/lookup?number=LR-LOOKUP')->assertForbidden();

    grantTransportAbility($member, 'lr-receipts:view-lr-receipts');
    getJson('api/v1/consignments/lookup?number=LR-LOOKUP')
        ->assertOk()
        ->assertJsonMissingPath('data.0.tr_rate');

    grantTransportAbility($member, 'lr-receipts:view-transport-revenue');
    getJson('api/v1/consignments/lookup?number=LR-LOOKUP')->assertOk();
});

test('module catalogue offers operational defaults without financial visibility', function (): void {
    $entries = collect(app(AbilityCatalog::class)->all())->keyBy('ability');
    $transport = $entries->filter(fn (array $entry, string $key): bool => str_starts_with($key, 'lr-receipts:'));

    expect($transport)->toHaveCount(29)
        ->and($transport['lr-receipts:create-invoice-receipts']['depends_on'])->not->toContain('create-invoice')
        ->and($transport['lr-receipts:view-dispatch-board']['presets'])->toBe(['manager', 'read-only'])
        ->and($transport['lr-receipts:view-transport-tracking']['presets'])->toBe(['manager', 'read-only'])
        ->and($transport['lr-receipts:manage-transport-tracking']['presets'])->toBe(['manager'])
        ->and($transport['lr-receipts:view-transport-revenue']['presets'])->toBe([])
        ->and($transport['lr-receipts:view-transport-costs']['presets'])->toBe([])
        ->and($transport['lr-receipts:view-transport-profitability']['presets'])->toBe([]);
});

test('lorry financial fields require costs rather than revenue', function (): void {
    $lorry = transportDocument(Invoice::TYPE_LORRY_RECEIPT, ['tr_lorry_hire_amount' => 60000]);
    $member = actAsTransportMember(['lr-receipts:view-lorry-receipts']);

    getJson("api/v1/invoices/{$lorry->id}")
        ->assertOk()
        ->assertJsonMissingPath('data.total')
        ->assertJsonMissingPath('data.tr_lorry_hire_amount')
        ->assertJsonMissingPath('data.items.0.price');

    grantTransportAbility($member, 'lr-receipts:view-transport-revenue');
    getJson("api/v1/invoices/{$lorry->id}")
        ->assertOk()
        ->assertJsonMissingPath('data.tr_lorry_hire_amount');

    grantTransportAbility($member, 'lr-receipts:view-transport-costs');
    getJson("api/v1/invoices/{$lorry->id}")
        ->assertOk()
        ->assertJsonPath('data.tr_lorry_hire_amount', 60000)
        ->assertJsonPath('data.items.0.price', 75000);
});

test('POD and workspace endpoints reject another companys LR', function (): void {
    $otherCompany = Company::factory()->create();
    $other = Invoice::factory()->create([
        'company_id' => $otherCompany->id,
        'type' => Invoice::TYPE_LR_RECEIPT,
    ]);
    actAsTransportMember([
        'lr-receipts:view-dispatch-board',
        'lr-receipts:manage-pod',
        'lr-receipts:review-pod',
    ]);

    getJson("api/v1/lr-dispatch/lrs/{$other->id}")->assertNotFound();
    getJson("api/v1/invoices/{$other->id}/related-documents")->assertNotFound();
    postJson("api/v1/invoices/{$other->id}/pod", [
        'file' => UploadedFile::fake()->image('other.jpg'),
    ])->assertNotFound();
    postJson("api/v1/invoices/{$other->id}/pod/1/review", ['status' => 'APPROVED'])->assertNotFound();
});
