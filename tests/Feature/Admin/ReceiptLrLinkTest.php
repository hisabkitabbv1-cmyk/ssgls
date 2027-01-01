<?php

use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Modules\LrReceipts\Models\LorryReceiptLrLink;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;
use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function () {
    // HisabKitab feature — the receipt behavior under test needs the module on.
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();

    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $user = User::find(1);
    $this->companyId = $user->companies()->first()->id;
    $this->withHeaders([
        'company' => $this->companyId,
    ]);
    Sanctum::actingAs($user, ['*']);
});

/**
 * An LR receipt saved through the API, so it carries the same shape as one
 * made in the app. Its LR number is its invoice number.
 */
function createLrReceipt(string $number): Invoice
{
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => $number,
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'Consignment',
                'quantity' => 1,
                'price' => 50000,
                'total' => 50000,
                'tr_from_name' => 'Hubli',
                'tr_to_name' => 'Bangalore',
                'tr_truck_no' => 'KA25AB1234',
            ]),
        ],
    ]))->assertOk();

    return Invoice::query()->where('invoice_number', $number)->where('type', Invoice::TYPE_LR_RECEIPT)->firstOrFail();
}

/**
 * @param  list<string>  $lrNumbers  one consignment line per LR number
 */
function invoiceReceiptPayload(array $lrNumbers, ?string $invoiceNumber = null): array
{
    $firstLr = Invoice::query()->where('invoice_number', $lrNumbers[0] ?? null)->first();

    return Invoice::factory()->raw([
        'customer_id' => $firstLr?->customer_id ?? Customer::factory()->create(['company_id' => test()->companyId])->id,
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'invoice_number' => $invoiceNumber ?? 'IR-'.uniqid(),
        'items' => array_map(
            fn (string $number): array => InvoiceItem::factory()->raw([
                'name' => $number !== '' ? $number : 'Consignment',
                'quantity' => 1,
                'price' => 50000,
                'total' => 50000,
                'tr_consignment_number' => $number,
            ]),
            $lrNumbers,
        ),
    ]);
}

function lorryPayload(?string $lrNumbers, ?string $invoiceNumber = null): array
{
    return Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'invoice_number' => $invoiceNumber ?? 'LW-'.uniqid(),
        'tr_received_no_bilties' => $lrNumbers,
        'items' => [],
    ]);
}

test('an invoice receipt line stores the LR it bills', function () {
    $lr = createLrReceipt('LR-1001');

    postJson('api/v1/invoices', invoiceReceiptPayload(['LR-1001']))->assertOk();

    $line = InvoiceItem::query()->where('source_lr_invoice_id', $lr->id)->first();

    expect($line)->not->toBeNull()
        ->and($line->tr_consignment_number)->toBe('LR-1001');
});

test('an invoice receipt with an LR number that does not exist is refused', function () {
    postJson('api/v1/invoices', invoiceReceiptPayload(['LR-9999']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['items.0.tr_consignment_number']);

    expect(Invoice::query()->where('type', Invoice::TYPE_INVOICE_RECEIPT)->count())->toBe(0);
});

test('an invoice receipt line without an LR number is refused', function () {
    postJson('api/v1/invoices', invoiceReceiptPayload(['']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['items.0.tr_consignment_number']);
});

test('an LR update preserves an explicit POD exemption', function (): void {
    $lr = createLrReceipt('LR-POD-EXEMPT');
    $lr->forceFill(['tr_pod_required' => false])->save();

    putJson("api/v1/invoices/{$lr->id}", Invoice::factory()->raw([
        'customer_id' => $lr->customer_id,
        'consignee_customer_id' => $lr->consignee_customer_id,
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => $lr->invoice_number,
        'tr_pod_required' => false,
        'items' => [InvoiceItem::factory()->raw([
            'name' => 'Consignment', 'quantity' => 1, 'price' => 50000, 'total' => 50000,
            'tr_from_name' => 'Hubli', 'tr_to_name' => 'Bangalore',
        ])],
    ]))->assertOk();

    expect($lr->fresh()->tr_pod_required)->toBeFalse();
});

test('an LR cannot be billed on a second invoice receipt', function () {
    createLrReceipt('LR-1002');

    postJson('api/v1/invoices', invoiceReceiptPayload(['LR-1002'], 'IR-FIRST'))->assertOk();

    postJson('api/v1/invoices', invoiceReceiptPayload(['LR-1002'], 'IR-SECOND'))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['items.0.tr_consignment_number']);

    expect(Invoice::query()->where('invoice_number', 'IR-SECOND')->exists())->toBeFalse();
});

test('an LR cannot appear twice on one invoice receipt', function () {
    createLrReceipt('LR-1003');

    postJson('api/v1/invoices', invoiceReceiptPayload(['LR-1003', 'LR-1003']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['items.1.tr_consignment_number']);
});

test('an invoice receipt can be saved again with its own LR', function () {
    createLrReceipt('LR-1004');

    $receipt = postJson('api/v1/invoices', invoiceReceiptPayload(['LR-1004']))->json('data');

    putJson("api/v1/invoices/{$receipt['id']}", array_merge(
        invoiceReceiptPayload(['LR-1004'], $receipt['invoice_number']),
        ['id' => $receipt['id']],
    ))->assertOk();
});

test('a lorry receipt lists several LRs as one readable number list', function () {
    $first = createLrReceipt('LR-1005');
    $second = createLrReceipt('LR-1006');

    $response = postJson('api/v1/invoices', lorryPayload('LR-1005,  LR-1006'))->assertOk();

    $lorry = Invoice::query()->findOrFail($response->json('data.id'));

    expect($lorry->tr_received_no_bilties)->toBe('LR-1005, LR-1006')
        ->and(LorryReceiptLrLink::query()->where('lorry_invoice_id', $lorry->id)->pluck('lr_invoice_id')->sort()->values()->all())
        ->toBe([$first->id, $second->id]);
});

test('a lorry receipt with an LR number that does not exist is refused', function () {
    createLrReceipt('LR-1007');

    postJson('api/v1/invoices', lorryPayload('LR-1007 LR-8888'))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['tr_received_no_bilties']);

    expect(Invoice::query()->where('type', Invoice::TYPE_LORRY_RECEIPT)->count())->toBe(0);
});

test('a lorry receipt cannot list the same LR twice', function () {
    createLrReceipt('LR-1008');

    postJson('api/v1/invoices', lorryPayload('LR-1008, LR-1008'))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['tr_received_no_bilties']);
});

test('the same LR can be carried by a lorry receipt and billed on an invoice receipt', function () {
    createLrReceipt('LR-1009');

    postJson('api/v1/invoices', invoiceReceiptPayload(['LR-1009']))->assertOk();
    postJson('api/v1/invoices', lorryPayload('LR-1009'))->assertOk();
});

test('deleting a lorry receipt releases its LR links', function () {
    createLrReceipt('LR-1010');

    $lorry = postJson('api/v1/invoices', lorryPayload('LR-1010'))->json('data');

    expect(LorryReceiptLrLink::query()->where('lorry_invoice_id', $lorry['id'])->exists())->toBeTrue();

    postJson('api/v1/invoices/delete', ['ids' => [$lorry['id']]])->assertOk();

    expect(LorryReceiptLrLink::query()->where('lorry_invoice_id', $lorry['id'])->exists())->toBeFalse();
});

test('lookup reports found, not found and billed LR numbers', function () {
    createLrReceipt('LR-1011');

    getJson('api/v1/consignments/lookup?number=LR-1011')
        ->assertOk()
        ->assertJsonPath('status', 'found')
        ->assertJsonPath('data.0.tr_truck_no', 'KA25AB1234');

    getJson('api/v1/consignments/lookup?number=LR-0000')
        ->assertOk()
        ->assertJsonPath('status', 'not_found');

    postJson('api/v1/invoices', invoiceReceiptPayload(['LR-1011'], 'IR-LOOKUP'))->assertOk();

    getJson('api/v1/consignments/lookup?number=LR-1011')
        ->assertOk()
        ->assertJsonPath('status', 'billed')
        ->assertJsonPath('billed_on', 'IR-LOOKUP');
});

test('an LR can have historical links on different lorry receipts', function () {
    createLrReceipt('LR-1012');

    postJson('api/v1/invoices', lorryPayload('LR-1012', 'LW-FIRST'))->assertOk();
    postJson('api/v1/invoices', lorryPayload('LR-1012', 'LW-SECOND'))->assertOk();

    expect(LorryReceiptLrLink::query()->where('lr_invoice_id', Invoice::query()->where('invoice_number', 'LR-1012')->value('id'))->count())->toBe(2);
});

test('a lorry receipt can be saved again with its own LRs', function () {
    createLrReceipt('LR-1013');
    createLrReceipt('LR-1014');

    $lorry = postJson('api/v1/invoices', lorryPayload('LR-1013', 'LW-OWN'))->json('data');

    putJson("api/v1/invoices/{$lorry['id']}", array_merge(
        lorryPayload('LR-1013, LR-1014', 'LW-OWN'),
        ['id' => $lorry['id']],
    ))->assertOk();

    expect(LorryReceiptLrLink::query()->where('lorry_invoice_id', $lorry['id'])->count())->toBe(2);
});

test('an LR becomes free for another lorry once its lorry receipt is deleted', function () {
    createLrReceipt('LR-1015');

    $first = postJson('api/v1/invoices', lorryPayload('LR-1015', 'LW-A'))->json('data');
    postJson('api/v1/invoices/delete', ['ids' => [$first['id']]])->assertOk();

    postJson('api/v1/invoices', lorryPayload('LR-1015', 'LW-B'))->assertOk();
});

test('lookup says which other lorry carries the LR', function () {
    createLrReceipt('LR-1016');

    $lorry = postJson('api/v1/invoices', lorryPayload('LR-1016', 'LW-CARRIES'))->json('data');

    getJson('api/v1/consignments/lookup?number=LR-1016')
        ->assertOk()
        ->assertJsonPath('on_lorry', 'LW-CARRIES');

    getJson("api/v1/consignments/lookup?number=LR-1016&exclude_lorry={$lorry['id']}")
        ->assertOk()
        ->assertJsonPath('on_lorry', null);
});
