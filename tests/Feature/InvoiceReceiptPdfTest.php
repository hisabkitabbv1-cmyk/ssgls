<?php

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Metadata\Models\CustomField;
use App\Domains\Receivables\Application\PaymentAllocationService;
use App\Domains\Receivables\Jobs\GeneratePaymentPdfJob;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Receivables\Models\PaymentAllocation;
use App\Domains\Sales\Application\InvoiceService;
use App\Domains\Sales\Jobs\GenerateInvoicePdfJob;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Taxation\Models\Tax;
use App\Platform\Operations\Models\Setting;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\LrReceipts\Application\InvoiceReceiptPdfPresenter;

use function Pest\Laravel\get;
use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function () {
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();

    Artisan::call('db:seed', ['class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['class' => 'DemoSeeder', '--force' => true]);

    $this->user = User::find(1);
    $this->company = $this->user->companies()->first();
    $this->withHeaders(['company' => $this->company->id]);
    Sanctum::actingAs($this->user, ['*']);
    Storage::fake('public');
    config(['pdf.driver' => 'dompdf']);
});

function makeInvoiceReceipt(array $overrides = []): Invoice
{
    $invoice = Invoice::factory()->create([
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'creator_id' => 1,
        'sub_total' => 15000,
        'total' => 15000,
        'due_amount' => 15000,
        'discount' => 0,
        'discount_val' => 0,
        'discount_per_item' => 'NO',
        'tax' => 0,
        'tax_per_item' => 'NO',
        'notes' => null,
        ...$overrides,
    ]);

    $invoice->items()->create([
        'company_id' => $invoice->company_id,
        'name' => 'CN-100',
        'quantity' => 1,
        'price' => 15000,
        'total' => 15000,
        'discount' => 0,
        'discount_type' => 'fixed',
        'discount_val' => 0,
        'tax' => 0,
        'tr_rate' => 10000,
        'tr_lr_charge' => 5000,
        'tr_consignment_number' => 'CN-100',
        'tr_from_name' => 'DELHI',
        'tr_to_name' => 'MUMBAI',
    ]);

    return $invoice->fresh();
}

function receiptAllocationPayment(Invoice $invoice, int $amount, int $tds = 0, int $otherDeduction = 0): Payment
{
    return Payment::factory()->create([
        ...$invoice->only(['company_id', 'customer_id', 'currency_id']),
        'amount' => $amount,
        'base_amount' => $amount,
        'exchange_rate' => 1,
        'tds_amount' => $tds,
        'base_tds_amount' => $tds,
        'other_deduction_amount' => $otherDeduction,
        'base_other_deduction_amount' => $otherDeduction,
    ]);
}

function renderInvoiceReceipt(Invoice $invoice): string
{
    request()->query->set('preview', true);

    return App::make(InvoiceService::class)->getPdfData($invoice)->render();
}

test('transport lines keep the four charge calculation and minor units', function () {
    $invoice = makeInvoiceReceipt(['sub_total' => 25000, 'total' => 25000, 'due_amount' => 25000]);
    $invoice->items()->create([
        'company_id' => $invoice->company_id,
        'name' => 'CN-200',
        'quantity' => 1,
        'price' => 10000,
        'total' => 10000,
        'discount' => 0,
        'discount_type' => 'fixed',
        'discount_val' => 0,
        'tax' => 0,
        'tr_rate' => 1000,
        'tr_other_charge' => 2000,
        'tr_lr_charge' => 3000,
        'tr_dd_charge' => 4000,
    ]);

    $presented = App::make(InvoiceReceiptPdfPresenter::class)->present($invoice->fresh());

    expect(array_column($presented['lines'], 'total'))->toBe([15000, 10000])
        ->and($presented['lines'][0]['rate'])->toBe(10000)
        ->and($presented['lines'][0]['lr_charge'])->toBe(5000)
        ->and($presented['lines'][1]['rate'])->toBe(1000)
        ->and($presented['lines'][1]['other_charge'])->toBe(2000)
        ->and($presented['lines'][1]['dd_charge'])->toBe(4000)
        ->and($presented['calculated_total'])->toBe(25000)
        ->and($presented['grand_total'])->toBe(25000)
        ->and(App::make(InvoiceReceiptPdfPresenter::class)->minorToMajor(10000))->toBe('100')
        ->and(App::make(InvoiceReceiptPdfPresenter::class)->minorToMajor(1050))->toBe('10.5');
});

test('the stored invoice total is authoritative when legacy lines do not reconcile', function () {
    Log::spy();
    $invoice = makeInvoiceReceipt(['sub_total' => 20000, 'total' => 20000, 'due_amount' => 20000]);

    $presented = App::make(InvoiceReceiptPdfPresenter::class)->present($invoice);
    $html = renderInvoiceReceipt($invoice);

    expect($presented['calculated_total'])->toBe(15000)
        ->and($presented['grand_total'])->toBe(20000)
        ->and($presented['amount_in_words'])->toBe('TWO HUNDRED RUPEES ONLY')
        ->and($html)->toContain('receipt-financial-summary')
        ->toContain('200.00');

    Log::shouldHaveReceived('warning')->twice()->with(
        'Transport Invoice Receipt line total does not reconcile with the stored invoice total.',
        Mockery::on(fn (array $context): bool => $context['calculated_total'] === 15000 && $context['invoice_total'] === 20000),
    );
});

test('the footer keeps company and preparation labels without a signature block', function () {
    $this->user->update(['name' => 'Original Creator']);
    $invoice = makeInvoiceReceipt();

    $presented = App::make(InvoiceReceiptPdfPresenter::class)->present($invoice);
    $html = renderInvoiceReceipt($invoice);

    expect($presented)->not->toHaveKeys(['signature_name', 'signature_path'])
        ->and($html)->toContain('for-company')
        ->toContain('Prepared by :')
        ->toContain('Checked by :')
        ->not->toContain('signature-table')
        ->not->toContain('signature-image')
        ->not->toContain('sig-label')
        ->not->toContain('EMP Code')
        ->not->toContain('Original Creator')
        ->not->toContain('Signature');
});

test('settlement and deductions use stored balances without changing financial records', function () {
    $invoice = makeInvoiceReceipt(['due_amount' => 4000, 'paid_status' => Invoice::STATUS_PARTIALLY_PAID]);
    PaymentAllocation::factory()->create([
        'invoice_id' => $invoice->id,
        'amount' => 7000,
        'base_amount' => 7000,
        'tds_amount' => 2000,
        'base_tds_amount' => 2000,
        'other_deduction_amount' => 2000,
        'base_other_deduction_amount' => 2000,
    ]);

    $before = $invoice->only(['sub_total', 'total', 'due_amount', 'tax', 'discount_val']);
    $presented = App::make(InvoiceReceiptPdfPresenter::class)->present($invoice);
    $html = renderInvoiceReceipt($invoice);

    expect($presented['settled_total'])->toBe(11000)
        ->and($presented['bank_received'])->toBe(7000)
        ->and($presented['tds_amount'])->toBe(2000)
        ->and($presented['other_deduction_amount'])->toBe(2000)
        ->and($html)->toContain('Total Settled')
        ->toContain('Bank Received')
        ->toContain('Other Deduction')
        ->toContain('Amount Due')
        ->and($invoice->fresh()->only(['sub_total', 'total', 'due_amount', 'tax', 'discount_val']))->toEqual($before);
});

test('official notes printed fields and payment links are available to transport receipts', function () {
    $invoice = makeInvoiceReceipt([
        'notes' => 'Please quote the bill number.',
        'payment_link' => 'https://pay.example.test/{INVOICE_NUMBER}',
    ]);
    $field = CustomField::factory()->create([
        'company_id' => $invoice->company_id,
        'model_type' => 'Invoice',
        'name' => 'Transport reference',
        'label' => 'Transport reference',
        'slug' => 'transport_reference',
        'type' => 'Text',
        'placement' => CustomField::PLACEMENT_DOCUMENT,
    ]);
    $invoice->fields()->create([
        'company_id' => $invoice->company_id,
        'custom_field_id' => $field->id,
        'type' => 'Text',
        'string_answer' => 'TR-REFERENCE-100',
    ]);

    $html = renderInvoiceReceipt($invoice->fresh());

    expect($html)->toContain('Please quote the bill number.')
        ->toContain('Transport reference')
        ->toContain('TR-REFERENCE-100')
        ->toContain('Pay Online')
        ->toContain('https://pay.example.test/');
});

test('the transport invoice receipt renders a real pdf with a company logo', function () {
    $invoice = makeInvoiceReceipt();
    $this->company
        ->addMediaFromString(base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ))
        ->usingFileName('logo.png')
        ->toMediaCollection('logo');

    $response = get("/invoices/pdf/{$invoice->unique_hash}");

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->getContent())->toStartWith('%PDF-');

    get("/invoices/pdf/{$invoice->unique_hash}?preview=true")
        ->assertOk()
        ->assertSee('src="data:image/png;base64,', false);
});

test('transport financial summaries show stored discounts and document taxes', function () {
    $invoice = makeInvoiceReceipt([
        'total' => 17000,
        'due_amount' => 17000,
        'discount' => 1000,
        'discount_val' => 1000,
        'discount_type' => 'fixed',
        'tax' => 3000,
    ]);
    Tax::factory()->create([
        'invoice_id' => $invoice->id,
        'company_id' => $invoice->company_id,
        'name' => 'GST',
        'percent' => 20,
        'calculation_type' => 'percentage',
        'amount' => 3000,
        'base_amount' => 3000,
    ]);

    $html = renderInvoiceReceipt($invoice->fresh());

    expect($html)->toContain('receipt-financial-summary')
        ->toContain('Subtotal')
        ->toContain('Discount')
        ->toContain('GST')
        ->toContain('20%')
        ->toContain('170.00');
});

test('an existing receipt still renders after the company switches transport off', function () {
    $invoice = makeInvoiceReceipt();

    CompanySetting::setSettings([
        'module_lr_receipts' => 'NO',
    ], $invoice->company_id);

    $html = renderInvoiceReceipt($invoice->fresh());

    expect($html)->toContain('CN-100')
        ->toContain('150.00');
});

test('receipt archive refreshes run after commit and skip standard invoices', function () {
    $receipt = makeInvoiceReceipt(['status' => Invoice::STATUS_SENT]);
    $payment = receiptAllocationPayment($receipt, 15000, 2000);
    $service = App::make(PaymentAllocationService::class);

    Queue::fake();

    DB::transaction(function () use ($service, $payment, $receipt): void {
        $service->replace($payment, [[
            'invoice_id' => $receipt->id,
            'amount' => 13000,
            'tds_amount' => 2000,
        ]]);

        Queue::assertNothingPushed();
    });

    Queue::assertPushed(GenerateInvoicePdfJob::class, fn (GenerateInvoicePdfJob $job): bool => $job->invoice->id === $receipt->id
        && $job->deleteExistingFile === true);

    $standard = makeInvoiceReceipt([
        'type' => Invoice::TYPE_INVOICE,
        'template_name' => 'invoice1',
        'status' => Invoice::STATUS_SENT,
    ]);
    $standardPayment = receiptAllocationPayment($standard, 15000);

    Queue::fake();
    $service->replace($standardPayment, [[
        'invoice_id' => $standard->id,
        'amount' => 15000,
    ]]);

    Queue::assertNotPushed(GenerateInvoicePdfJob::class);

    Queue::fake();
    expect(fn () => DB::transaction(function () use ($service, $payment, $receipt): void {
        $service->replace($payment, [[
            'invoice_id' => $receipt->id,
            'amount' => 13000,
            'tds_amount' => 2000,
        ]]);

        throw new RuntimeException('Force the surrounding transaction to roll back.');
    }))->toThrow(RuntimeException::class);

    Queue::assertNothingPushed();
});

test('moving deleting and applying credit refreshes every affected receipt archive', function () {
    $first = makeInvoiceReceipt(['status' => Invoice::STATUS_SENT, 'sent' => true]);
    $second = makeInvoiceReceipt([
        ...$first->only(['company_id', 'customer_id', 'currency_id']),
        'status' => Invoice::STATUS_SENT,
        'sent' => true,
    ]);
    $payment = receiptAllocationPayment($first, 15000);
    $service = App::make(PaymentAllocationService::class);

    $service->replace($payment, [['invoice_id' => $first->id, 'amount' => 15000]]);

    Queue::fake();
    $service->replace($payment, [['invoice_id' => $second->id, 'amount' => 15000]]);

    Queue::assertPushed(GenerateInvoicePdfJob::class, 2);
    Queue::assertPushed(GenerateInvoicePdfJob::class, fn (GenerateInvoicePdfJob $job): bool => $job->invoice->id === $first->id);
    Queue::assertPushed(GenerateInvoicePdfJob::class, fn (GenerateInvoicePdfJob $job): bool => $job->invoice->id === $second->id);

    Queue::fake();
    $service->replace($payment, []);

    Queue::assertPushed(GenerateInvoicePdfJob::class, fn (GenerateInvoicePdfJob $job): bool => $job->invoice->id === $second->id);

    Queue::fake();
    $service->applyCustomerCredits($first->company_id, $first->customer_id, [[
        'payment_id' => $payment->id,
        'invoice_id' => $first->id,
        'amount' => 15000,
    ]]);

    Queue::assertPushed(GenerateInvoicePdfJob::class, fn (GenerateInvoicePdfJob $job): bool => $job->invoice->id === $first->id);
});

test('a committed tds allocation replaces the stored receipt pdf without changing invoice totals', function () {
    Setting::setSetting('save_pdf_to_disk', 'YES');
    Queue::fake([GeneratePaymentPdfJob::class]);

    $invoice = makeInvoiceReceipt(['status' => Invoice::STATUS_SENT]);
    $before = $invoice->only(['sub_total', 'total', 'tax', 'discount_val']);

    expect($invoice->generatePDF('invoice', $invoice->invoice_number, true))->toBeTrue();

    $originalMedia = $invoice->fresh()->getMedia('invoice')->sole();
    $payment = receiptAllocationPayment($invoice, 15000, 2000, 1000);

    App::make(PaymentAllocationService::class)->replace($payment, [[
        'invoice_id' => $invoice->id,
        'amount' => 12000,
        'tds_amount' => 2000,
        'other_deduction_amount' => 1000,
    ]]);

    $fresh = $invoice->fresh();
    $archives = $fresh->getMedia('invoice');
    $presented = App::make(InvoiceReceiptPdfPresenter::class)->present($fresh);

    expect($archives)->toHaveCount(1)
        ->and($archives->sole()->id)->not->toBe($originalMedia->id)
        ->and($fresh->due_amount)->toBe(0)
        ->and($fresh->only(['sub_total', 'total', 'tax', 'discount_val']))->toEqual($before)
        ->and($presented['bank_received'])->toBe(12000)
        ->and($presented['tds_amount'])->toBe(2000)
        ->and($presented['other_deduction_amount'])->toBe(1000)
        ->and($presented['settled_total'])->toBe(15000);
});
