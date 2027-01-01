<?php

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Receivables\Models\PaymentAllocation;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\LrReceipts\Application\LrPodService;
use Modules\LrReceipts\Models\LorryReceiptLrLink;
use Modules\LrReceipts\Models\LrPodReview;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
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
        'customer_id' => $lr->customer_id,
        'items' => [InvoiceItem::factory()->raw([
            'name' => 'LR-2001', 'quantity' => 1, 'price' => 50000, 'total' => 50000, 'tr_consignment_number' => 'LR-2001',
        ])],
    ]))->assertOk()->json('data');

    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'tr_received_no_bilties' => 'LR-2001',
        'tr_lorry_no' => 'KA25AB1234',
        'tr_lorry_hire_amount' => 2500000,
        'tr_other_charges_amount' => 100000,
        'tr_advance_amount' => 500000,
        'tr_balance_amount' => 2100000,
        'tr_detention_amount' => 50000,
        'tr_less_deduction_claims_amount' => 50000,
        'tr_net_amount_payable' => 2600000,
        'tr_final_amount_paid' => 2000000,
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
        ->assertJsonPath('data.lr.from', 'PUNE')
        ->assertJsonPath('data.invoice_receipts.0.id', $receipt['id'])
        ->assertJsonPath('data.invoice_receipts.0.payments.0.amount', 20000)
        ->assertJsonPath('data.lorry_receipts.0.lorry_no', 'KA25AB1234')
        ->assertJsonPath('data.lorry_receipts.0.hire_particulars.lorry_hire_amount', 2500000)
        ->assertJsonPath('data.lorry_receipts.0.hire_particulars.advance_amount', 500000)
        ->assertJsonPath('data.lorry_receipts.0.final_payment_details.net_amount_payable', 2600000)
        ->assertJsonPath('data.lorry_receipts.0.final_payment_details.final_amount_paid', 2000000)
        ->assertJsonPath('data.lorry_receipts.0.supplier_cost', 2600000)
        ->assertJsonPath('data.lorry_receipts.0.trip_analysis.result', -2550000)
        ->assertJsonPath('data.lorry_receipts.0.trip_analysis.status', 'loss')
        ->assertJsonPath('data.lorry_receipts.0.trip_analysis.margin_percent', -5100)
        ->assertJsonMissingPath('data.lorry_receipts.0.hire_particulars.balance_payable_at')
        ->assertJsonPath('data.pod.files', []);
});

test('related documents uses the matching consignment line for each LR on a shared invoice receipt', function () {
    $first = chainLr('LR-SHARED-001');
    $second = chainLr('LR-SHARED-002');
    $second->update(['customer_id' => $first->customer_id]);

    $receipt = postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'customer_id' => $first->customer_id,
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'LR-SHARED-001', 'quantity' => 1, 'price' => 1000000, 'total' => 1000000,
                'tr_consignment_number' => 'LR-SHARED-001', 'tr_rate' => 900000, 'tr_other_charge' => 100000,
            ]),
            InvoiceItem::factory()->raw([
                'name' => 'LR-SHARED-002', 'quantity' => 1, 'price' => 2000000, 'total' => 2000000,
                'tr_consignment_number' => 'LR-SHARED-002', 'tr_rate' => 1800000, 'tr_other_charge' => 200000,
            ]),
        ],
    ]))->assertOk()->json('data');

    getJson("api/v1/invoices/{$first->id}/related-documents")
        ->assertOk()
        ->assertJsonPath('data.invoice_receipts.0.consignment.consignment_no', 'LR-SHARED-001')
        ->assertJsonPath('data.invoice_receipts.0.consignment.amount', 1000000)
        ->assertJsonPath('data.invoice_receipts.0.total', $receipt['total']);

    getJson("api/v1/invoices/{$second->id}/related-documents")
        ->assertOk()
        ->assertJsonPath('data.invoice_receipts.0.consignment.consignment_no', 'LR-SHARED-002')
        ->assertJsonPath('data.invoice_receipts.0.consignment.amount', 2000000)
        ->assertJsonPath('data.invoice_receipts.0.total', $receipt['total']);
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
        ->assertJsonPath('data.lr.from', 'TUMB')
        ->assertJsonPath('data.lr.to', 'BOKARO');
});

test('trip analysis combines every LR on the trip without using unrelated receipt lines', function (): void {
    $first = chainLr('LR-TRIP-A');
    $second = chainLr('LR-TRIP-B');
    $second->update(['customer_id' => $first->customer_id]);

    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'customer_id' => $first->customer_id,
        'invoice_number' => 'TRIP-BILLING',
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'LR-TRIP-A', 'quantity' => 1, 'price' => 5000000, 'total' => 5000000,
                'tr_consignment_number' => 'LR-TRIP-A',
            ]),
            InvoiceItem::factory()->raw([
                'name' => 'LR-TRIP-B', 'quantity' => 1, 'price' => 3000000, 'total' => 3000000,
                'tr_consignment_number' => 'LR-TRIP-B',
            ]),
        ],
    ]))->assertOk();

    $lorryId = postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'invoice_number' => 'TRIP-LORRY',
        'tr_received_no_bilties' => 'LR-TRIP-A',
        'tr_lorry_hire_amount' => 7300000,
        'tr_net_amount_payable' => 7300000,
        'items' => [],
    ]))->assertOk()->json('data.id');
    LorryReceiptLrLink::query()->create([
        'company_id' => $this->companyId,
        'lorry_invoice_id' => $lorryId,
        'lr_invoice_id' => $second->id,
    ]);

    foreach ([$first, $second] as $lr) {
        getJson("api/v1/invoices/{$lr->id}/related-documents")
            ->assertOk()
            ->assertJsonPath('data.lorry_receipts.0.trip_analysis.lr_count', 2)
            ->assertJsonPath('data.lorry_receipts.0.trip_analysis.customer_billing', 8000000)
            ->assertJsonPath('data.lorry_receipts.0.trip_analysis.supplier_cost', 7300000)
            ->assertJsonPath('data.lorry_receipts.0.trip_analysis.result', 700000)
            ->assertJsonPath('data.lorry_receipts.0.trip_analysis.status', 'profit')
            ->assertJsonPath('data.lorry_receipts.0.trip_analysis.margin_percent', 8.75);
    }
});

test('trip analysis does not invent a margin when the trip has no billing yet', function (): void {
    $lr = chainLr('LR-UNBILLED-TRIP');
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'invoice_number' => 'UNBILLED-LORRY',
        'tr_received_no_bilties' => 'LR-UNBILLED-TRIP',
        'tr_lorry_hire_amount' => 100000,
        'tr_net_amount_payable' => 100000,
        'items' => [],
    ]))->assertOk();

    getJson("api/v1/invoices/{$lr->id}/related-documents")
        ->assertOk()
        ->assertJsonPath('data.lorry_receipts.0.trip_analysis.customer_billing', 0)
        ->assertJsonPath('data.lorry_receipts.0.trip_analysis.result', -100000)
        ->assertJsonPath('data.lorry_receipts.0.trip_analysis.status', 'loss')
        ->assertJsonPath('data.lorry_receipts.0.trip_analysis.margin_percent', null);
});

test('related document dates follow company date and optional time preferences', function (): void {
    $lr = chainLr('LR-DATE-PREF');
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'invoice_number' => 'DATE-PREF-LORRY',
        'invoice_date' => '2026-12-04 13:45:00',
        'tr_received_no_bilties' => 'LR-DATE-PREF',
        'tr_advance_on' => '2026-12-04 13:45:00',
        'tr_final_balance_on' => '2026-12-04 13:45:00',
        'items' => [],
    ]))->assertOk();

    CompanySetting::setSettings([
        'carbon_date_format' => 'd/m/Y',
        'carbon_time_format' => 'H:i',
        'invoice_use_time' => 'NO',
    ], $this->companyId);
    getJson("api/v1/invoices/{$lr->id}/related-documents")
        ->assertOk()
        ->assertJsonPath('data.lorry_receipts.0.date', '04/12/2026')
        ->assertJsonPath('data.lorry_receipts.0.hire_particulars.advance_on', '04/12/2026')
        ->assertJsonPath('data.lorry_receipts.0.final_payment_details.final_balance_on', '04/12/2026');

    CompanySetting::setSettings(['invoice_use_time' => 'YES'], $this->companyId);
    getJson("api/v1/invoices/{$lr->id}/related-documents")
        ->assertOk()
        ->assertJsonPath('data.lorry_receipts.0.date', '04/12/2026 13:45')
        ->assertJsonPath('data.lorry_receipts.0.hire_particulars.advance_on', '04/12/2026 13:45')
        ->assertJsonPath('data.lorry_receipts.0.final_payment_details.final_balance_on', '04/12/2026 13:45');
});

test('follow up contacts show available LR and lorry party details only', function (): void {
    $lr = chainLr('LR-CONTACTS');
    $consignor = Customer::factory()->create(['company_id' => $this->companyId, 'name' => 'Consignor Industries', 'phone' => '9876543210']);
    $consignee = Customer::factory()->create(['company_id' => $this->companyId, 'name' => 'Consignee Industries', 'phone' => '9123456780']);
    $lr->update(['customer_id' => $consignor->id, 'consignee_customer_id' => $consignee->id]);

    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'invoice_number' => 'CONTACT-TRIP-1',
        'tr_received_no_bilties' => 'LR-CONTACTS',
        'tr_lorry_no' => 'KA25AB1234',
        'tr_owner_name' => 'Fleet Owner',
        'tr_owner_phone' => '9988776655',
        'tr_driver_name' => 'Driver One',
        'tr_driver_phone' => null,
        'tr_broker_name' => null,
        'tr_broker_phone' => null,
        'items' => [],
    ]))->assertOk();

    $secondLorryId = postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'invoice_number' => 'CONTACT-TRIP-2',
        'tr_lorry_no' => 'KA25CD5678',
        'tr_owner_name' => ' ',
        'tr_owner_phone' => '',
        'tr_driver_name' => null,
        'tr_driver_phone' => '9012345678',
        'tr_broker_name' => 'Broker Two',
        'tr_broker_phone' => '9090909090',
        'items' => [],
    ]))->assertOk()->json('data.id');
    // Historical transfer links can give one LR more than one carrying trip.
    LorryReceiptLrLink::query()->create([
        'company_id' => $this->companyId,
        'lorry_invoice_id' => $secondLorryId,
        'lr_invoice_id' => $lr->id,
    ]);

    $contacts = collect(getJson("api/v1/invoices/{$lr->id}/related-documents")->assertOk()->json('data.contacts'));

    expect($contacts->pluck('role')->all())->toBe(['consignor', 'consignee', 'owner', 'driver', 'driver', 'broker'])
        ->and($contacts[0]['phone'])->toBe('9876543210')
        ->and($contacts[1]['phone'])->toBe('9123456780')
        ->and($contacts[2]['lorry_receipt']['number'])->toBe('CONTACT-TRIP-1')
        ->and($contacts[2]['lorry_receipt']['lorry_no'])->toBe('KA25AB1234')
        ->and($contacts[3]['name'])->toBe('Driver One')
        ->and($contacts[3]['phone'])->toBeNull()
        ->and($contacts[4]['name'])->toBeNull()
        ->and($contacts[4]['phone'])->toBe('9012345678')
        ->and($contacts[5]['name'])->toBe('Broker Two');
});

test('follow up contacts omit empty and cross company parties', function (): void {
    $lr = chainLr('LR-PRIVATE-CONTACTS');
    $otherCompany = Company::factory()->create();
    $otherConsignor = Customer::factory()->create(['company_id' => $otherCompany->id, 'name' => 'Other Consignor', 'phone' => '9111111111']);
    $otherConsignee = Customer::factory()->create(['company_id' => $otherCompany->id, 'name' => 'Other Consignee', 'phone' => '9222222222']);
    $lr->update(['customer_id' => $otherConsignor->id, 'consignee_customer_id' => $otherConsignee->id]);

    getJson("api/v1/invoices/{$lr->id}/related-documents")
        ->assertOk()
        ->assertJsonPath('data.contacts', [])
        ->assertJsonPath('data.lr.consignor', null)
        ->assertJsonPath('data.lr.consignee', null);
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
        ->assertJsonPath('data.pod.files.0.name', 'pod-scan.pdf')
        ->assertJsonPath('data.pod.files.0.status', 'APPROVED')
        ->assertJsonPath('data.pod.has_approved', true);

    $this->get("api/v1/invoices/{$lr->id}/pod/{$mediaId}")->assertOk();

    $this->deleteJson("api/v1/invoices/{$lr->id}/pod/{$mediaId}")->assertOk();

    getJson("api/v1/invoices/{$lr->id}/related-documents")
        ->assertOk()
        ->assertJsonPath('data.pod.files', []);
});

test('uploading a replacement keeps exactly one POD and one review', function (): void {
    $lr = chainLr('LR-POD-REPLACEMENT');

    $firstId = $this->post("api/v1/invoices/{$lr->id}/pod", [
        'file' => UploadedFile::fake()->create('old-pod.pdf', 20, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
    $replacementId = $this->post("api/v1/invoices/{$lr->id}/pod", [
        'file' => UploadedFile::fake()->create('replacement-pod.pdf', 20, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

    expect($replacementId)->not->toBe($firstId)
        ->and($lr->fresh()->getMedia('proof_of_delivery')->sole()->id)->toBe($replacementId)
        ->and(LrPodReview::query()->where('invoice_id', $lr->id)->count())->toBe(1)
        ->and(LrPodReview::query()->where('invoice_id', $lr->id)->value('media_id'))->toBe($replacementId);

    $this->get("api/v1/invoices/{$lr->id}/pod/{$firstId}")->assertNotFound();
    getJson("api/v1/invoices/{$lr->id}/related-documents")
        ->assertOk()
        ->assertJsonCount(1, 'data.pod.files')
        ->assertJsonPath('data.pod.files.0.id', $replacementId);
});

test('dispatch can reject and approve a customer POD with an audit reason', function () {
    $lr = chainLr('LR-2003');
    $media = app(LrPodService::class)->attachCustomer($lr, UploadedFile::fake()->image('customer.jpg'), 99);

    postJson("api/v1/invoices/{$lr->id}/pod/{$media->id}/review", [
        'status' => 'REJECTED',
    ])->assertUnprocessable();

    postJson("api/v1/invoices/{$lr->id}/pod/{$media->id}/review", [
        'status' => 'REJECTED',
        'rejection_reason' => 'Signature is missing',
    ])->assertOk()
        ->assertJsonPath('data.status', 'REJECTED')
        ->assertJsonPath('data.rejection_reason', 'Signature is missing');

    getJson("api/v1/invoices/{$lr->id}/related-documents")
        ->assertJsonPath('data.pod.has_approved', false)
        ->assertJsonPath('data.pod.pending_count', 0);

    postJson("api/v1/invoices/{$lr->id}/pod/{$media->id}/review", ['status' => 'APPROVED'])
        ->assertOk()
        ->assertJsonPath('data.status', 'APPROVED')
        ->assertJsonPath('data.rejection_reason', null);

    $otherLr = chainLr('LR-2004');
    postJson("api/v1/invoices/{$otherLr->id}/pod/{$media->id}/review", ['status' => 'APPROVED'])->assertNotFound();

    $limited = User::factory()->create();
    $limited->companies()->attach($this->companyId);
    Sanctum::actingAs($limited, ['*']);
    postJson("api/v1/invoices/{$lr->id}/pod/{$media->id}/review", ['status' => 'APPROVED'])->assertForbidden();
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
