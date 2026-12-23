<?php

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Receivables\Jobs\GeneratePaymentPdfJob;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;
use function Tests\enableLrReceiptsModule;

beforeEach(function (): void {
    // HisabKitab feature — the receipt behavior under test needs the module on.
    enableLrReceiptsModule();

    Queue::fake([GeneratePaymentPdfJob::class]);
    Artisan::call('db:seed', ['--force' => true, '--class' => 'DatabaseSeeder']);
    Artisan::call('db:seed', ['--force' => true, '--class' => 'DemoSeeder']);

    $this->user = User::findOrFail(1);
    $this->company = $this->user->companies()->firstOrFail();
    $this->withHeaders(['company' => $this->company->id]);
    Sanctum::actingAs($this->user, ['*']);
});

test('creating a payment with tds and other deductions settles an invoice receipt balance and exposes breakdowns', function () {
    $invoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'status' => Invoice::STATUS_SENT,
        'sent' => true,
        'paid_status' => Invoice::STATUS_UNPAID,
        'sub_total' => 100000,
        'total' => 100000,
        'due_amount' => 100000,
        'exchange_rate' => 1,
        'base_sub_total' => 100000,
        'base_total' => 100000,
        'base_due_amount' => 100000,
    ]);

    $response = postJson('/api/v1/payments', [
        'payment_date' => '2026-12-03',
        'payment_number' => 'PAY-TDS-001',
        'customer_id' => $invoice->customer_id,
        'currency_id' => $invoice->currency_id,
        'exchange_rate' => 1,
        'amount' => 100000,
        'tds_amount' => 2000,
        'other_deduction_amount' => 1000,
        'allocations' => [
            [
                'invoice_id' => $invoice->id,
                'amount' => 97000,
                'tds_amount' => 2000,
                'other_deduction_amount' => 1000,
            ],
        ],
    ])->assertOk();

    $response
        ->assertJsonPath('data.amount', 100000)
        ->assertJsonPath('data.bank_amount', 97000)
        ->assertJsonPath('data.tds_amount', 2000)
        ->assertJsonPath('data.other_deduction_amount', 1000)
        ->assertJsonPath('data.allocated_amount', 100000)
        ->assertJsonPath('data.allocated_bank_amount', 97000)
        ->assertJsonPath('data.allocated_tds_amount', 2000)
        ->assertJsonPath('data.allocated_other_deduction_amount', 1000)
        ->assertJsonPath('data.unallocated_amount', 0)
        ->assertJsonPath('data.allocations.0.amount', 97000)
        ->assertJsonPath('data.allocations.0.tds_amount', 2000)
        ->assertJsonPath('data.allocations.0.other_deduction_amount', 1000)
        ->assertJsonPath('data.allocations.0.total_amount', 100000);

    $fresh = $invoice->fresh();
    expect($fresh->due_amount)->toBe(0)
        ->and($fresh->paid_status)->toBe(Invoice::STATUS_PAID)
        ->and($fresh->status)->toBe(Invoice::STATUS_COMPLETED);
});

test('other deduction joins bank and tds in the remaining invoice balance', function () {
    $invoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'status' => Invoice::STATUS_SENT,
        'sent' => true,
        'paid_status' => Invoice::STATUS_UNPAID,
        'sub_total' => 100000,
        'total' => 100000,
        'due_amount' => 100000,
        'exchange_rate' => 1,
        'base_sub_total' => 100000,
        'base_total' => 100000,
        'base_due_amount' => 100000,
    ]);

    postJson('/api/v1/payments', [
        'payment_date' => '2026-12-04',
        'payment_number' => 'PAY-DEDUCTIONS-001',
        'customer_id' => $invoice->customer_id,
        'currency_id' => $invoice->currency_id,
        'exchange_rate' => 1,
        'amount' => 65000,
        'tds_amount' => 5000,
        'other_deduction_amount' => 10000,
        'allocations' => [[
            'invoice_id' => $invoice->id,
            'amount' => 50000,
            'tds_amount' => 5000,
            'other_deduction_amount' => 10000,
        ]],
    ])
        ->assertOk()
        ->assertJsonPath('data.bank_amount', 50000)
        ->assertJsonPath('data.allocated_amount', 65000)
        ->assertJsonPath('data.unallocated_amount', 0)
        ->assertJsonPath('data.allocations.0.total_amount', 65000);

    $fresh = $invoice->fresh();
    expect($fresh->due_amount)->toBe(35000)
        ->and($fresh->base_due_amount)->toBe(35000)
        ->and($fresh->paid_status)->toBe(Invoice::STATUS_PARTIALLY_PAID);
});

test('allocation tds cannot exceed payment tds or apply to lr receipts', function () {
    $invoiceReceipt = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'status' => Invoice::STATUS_SENT,
        'sent' => true,
        'total' => 50000,
        'due_amount' => 50000,
    ]);

    postJson('/api/v1/payments', [
        'payment_date' => '2026-12-03',
        'payment_number' => 'PAY-TDS-002',
        'customer_id' => $invoiceReceipt->customer_id,
        'currency_id' => $invoiceReceipt->currency_id,
        'exchange_rate' => 1,
        'amount' => 50000,
        'tds_amount' => 500,
        'allocations' => [
            [
                'invoice_id' => $invoiceReceipt->id,
                'amount' => 49000,
                'tds_amount' => 1000,
            ],
        ],
    ])->assertStatus(422)
        ->assertJsonValidationErrors('allocations');

    $lrReceipt = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $invoiceReceipt->customer_id,
        'currency_id' => $invoiceReceipt->currency_id,
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'status' => Invoice::STATUS_SENT,
        'total' => 10000,
        'due_amount' => 10000,
    ]);

    postJson('/api/v1/payments', [
        'payment_date' => '2026-12-03',
        'payment_number' => 'PAY-TDS-003',
        'customer_id' => $invoiceReceipt->customer_id,
        'currency_id' => $invoiceReceipt->currency_id,
        'exchange_rate' => 1,
        'amount' => 10000,
        'tds_amount' => 0,
        'allocations' => [
            [
                'invoice_id' => $lrReceipt->id,
                'amount' => 10000,
                'tds_amount' => 0,
            ],
        ],
    ])->assertStatus(422)
        ->assertJsonValidationErrors('allocations');
});

test('updating a payment without allocations preserves existing tds allocations', function () {
    $invoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'type' => Invoice::TYPE_INVOICE,
        'status' => Invoice::STATUS_SENT,
        'sent' => true,
        'total' => 50000,
        'due_amount' => 50000,
    ]);

    $created = postJson('/api/v1/payments', [
        'payment_date' => '2026-12-03',
        'payment_number' => 'PAY-TDS-004',
        'customer_id' => $invoice->customer_id,
        'currency_id' => $invoice->currency_id,
        'exchange_rate' => 1,
        'amount' => 50000,
        'tds_amount' => 1000,
        'allocations' => [
            [
                'invoice_id' => $invoice->id,
                'amount' => 49000,
                'tds_amount' => 1000,
            ],
        ],
    ])->assertOk();

    $paymentId = $created->json('data.id');

    putJson("/api/v1/payments/{$paymentId}", [
        'payment_date' => '2026-12-03',
        'payment_number' => 'PAY-TDS-004',
        'customer_id' => $invoice->customer_id,
        'currency_id' => $invoice->currency_id,
        'exchange_rate' => 1,
        'amount' => 50000,
        'tds_amount' => 1000,
        'notes' => 'Updated note',
    ])->assertOk()
        ->assertJsonPath('data.allocated_tds_amount', 1000)
        ->assertJsonPath('data.allocations.0.tds_amount', 1000);
});

test('a vanilla-side company ignores tds input and enforces upstream rules', function () {
    // HisabKitab feature — the company sits on the Invoice side of the master
    // switch: tds_amount is dropped and upstream's allocation rules hold.
    CompanySetting::setSettings(['module_lr_receipts' => 'NO'], $this->company->id);

    $invoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'type' => Invoice::TYPE_INVOICE,
        'status' => Invoice::STATUS_SENT,
        'sent' => true,
        'paid_status' => Invoice::STATUS_UNPAID,
        'sub_total' => 100000,
        'total' => 100000,
        'due_amount' => 100000,
        'exchange_rate' => 1,
        'base_sub_total' => 100000,
    ]);

    postJson('/api/v1/payments', [
        'payment_date' => '2026-12-05',
        'payment_number' => 'PAY-0001',
        'customer_id' => $invoice->customer_id,
        'amount' => 80000,
        'tds_amount' => 20000,
        'other_deduction_amount' => 10000,
        'currency_id' => $invoice->currency_id,
        'exchange_rate' => 1,
        'allocations' => [
            ['invoice_id' => $invoice->id, 'amount' => 80000, 'tds_amount' => 20000, 'other_deduction_amount' => 10000],
        ],
    ])->assertOk();

    $payment = Payment::latest('id')->first();
    expect((int) $payment->tds_amount)->toBe(0)
        ->and((int) $payment->other_deduction_amount)->toBe(0)
        ->and((int) $payment->allocations->first()->other_deduction_amount)->toBe(0);

    // Upstream row rule: an allocation below one unit is rejected.
    putJson('/api/v1/payments/'.$payment->id.'/allocations', [
        'allocations' => [
            ['invoice_id' => $invoice->id, 'amount' => 0],
        ],
    ])->assertStatus(422);
});
