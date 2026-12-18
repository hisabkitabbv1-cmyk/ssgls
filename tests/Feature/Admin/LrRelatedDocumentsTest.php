<?php

use App\Domains\Accounts\Models\User;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Receivables\Models\PaymentAllocation;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Tests\enableLrReceiptsModule;

beforeEach(function () {
    // HisabKitab feature — the receipt behavior under test needs the module on.
    enableLrReceiptsModule();

    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $user = User::find(1);
    $this->companyId = $user->companies()->first()->id;
    $this->withHeaders(['company' => $this->companyId]);
    Sanctum::actingAs($user, ['*']);

    Storage::fake('local');
    Storage::fake('public');
});

/** An LR receipt with one consignment line, saved through the API. */
function chainLr(string $number): Invoice
{
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => $number,
        'items' => [InvoiceItem::factory()->raw([
            'name' => 'Consignment',
            'quantity' => 1,
            'price' => 50000,
            'total' => 50000,
            'tr_from_name' => 'Pune',
            'tr_to_name' => 'Delhi',
        ])],
    ]))->assertOk();

    return Invoice::query()->where('invoice_number', $number)->where('type', Invoice::TYPE_LR_RECEIPT)->firstOrFail();
}

test('related documents lists the invoice receipt, lorry receipt and payments of an LR', function () {
    $lr = chainLr('LR-2001');

    $receipt = postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'items' => [InvoiceItem::factory()->raw([
            'name' => 'LR-2001', 'quantity' => 1, 'price' => 50000, 'total' => 50000, 'tr_consignment_number' => 'LR-2001',
        ])],
    ]))->assertOk()->json('data');

    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'tr_received_no_bilties' => 'LR-2001',
        'tr_lorry_no' => 'KA25AB1234',
        'items' => [],
    ]))->assertOk();

    $payment = Payment::factory()->create(['company_id' => $this->companyId]);
    PaymentAllocation::query()->create([
        'company_id' => $this->companyId,
        'payment_id' => $payment->id,
        'invoice_id' => $receipt['id'],
        'amount' => 20000,
        'base_amount' => 20000,
    ]);

    $response = getJson("api/v1/invoices/{$lr->id}/related-documents")->assertOk();

    $response->assertJsonPath('data.lr.number', 'LR-2001')
        ->assertJsonPath('data.lr.from', 'Pune')
        ->assertJsonPath('data.invoice_receipts.0.id', $receipt['id'])
        ->assertJsonPath('data.invoice_receipts.0.payments.0.amount', 20000)
        ->assertJsonPath('data.lorry_receipts.0.lorry_no', 'KA25AB1234')
        ->assertJsonPath('data.lorry_receipts.0.bill', null)
        ->assertJsonPath('data.pod.files', []);
});

test('the route of the related documents page falls back to the LR when its first item has none', function () {
    // HisabKitab — older LRs carry their route on the invoice itself; only
    // newer consignment lines repeat it on the item.
    $lr = Invoice::factory()->create([
        'company_id' => $this->companyId,
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => 'LR-2004',
        'tr_from_name' => 'Tumb',
        'tr_to_name' => 'Bokaro',
    ]);

    InvoiceItem::factory()->create([
        'company_id' => $this->companyId,
        'invoice_id' => $lr->id,
        'tr_from_name' => null,
        'tr_to_name' => null,
    ]);

    getJson("api/v1/invoices/{$lr->id}/related-documents")
        ->assertOk()
        ->assertJsonPath('data.lr.from', 'Tumb')
        ->assertJsonPath('data.lr.to', 'Bokaro');
});

test('related documents is only for LR receipts', function () {
    $invoice = Invoice::factory()->create(['company_id' => $this->companyId, 'type' => Invoice::TYPE_INVOICE]);

    getJson("api/v1/invoices/{$invoice->id}/related-documents")->assertNotFound();
});

test('a proof of delivery can be uploaded, listed, downloaded and removed', function () {
    $lr = chainLr('LR-2002');

    $upload = $this->post("api/v1/invoices/{$lr->id}/pod", [
        'file' => UploadedFile::fake()->create('pod-scan.pdf', 20, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertCreated();

    $mediaId = $upload->json('data.id');

    getJson("api/v1/invoices/{$lr->id}/related-documents")
        ->assertOk()
        ->assertJsonPath('data.pod.files.0.id', $mediaId)
        ->assertJsonPath('data.pod.files.0.name', 'pod-scan.pdf');

    $this->get("api/v1/invoices/{$lr->id}/pod/{$mediaId}")->assertOk();

    $this->deleteJson("api/v1/invoices/{$lr->id}/pod/{$mediaId}")->assertOk();

    getJson("api/v1/invoices/{$lr->id}/related-documents")
        ->assertOk()
        ->assertJsonPath('data.pod.files', []);
});

test('a proof of delivery is refused for a non-LR invoice', function () {
    $invoice = Invoice::factory()->create(['company_id' => $this->companyId, 'type' => Invoice::TYPE_INVOICE]);

    $this->post("api/v1/invoices/{$invoice->id}/pod", [
        'file' => UploadedFile::fake()->create('pod.pdf', 20, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertNotFound();
});

test('a proof of delivery must be a pdf or image', function () {
    $lr = chainLr('LR-2003');

    $this->post("api/v1/invoices/{$lr->id}/pod", [
        'file' => UploadedFile::fake()->create('notes.txt', 5, 'text/plain'),
    ], ['Accept' => 'application/json'])->assertUnprocessable();
});
