<?php

// HisabKitab feature
use App\Domains\Contacts\Models\Customer;
use App\Domains\Purchases\Application\ChallanSettlementService;
use App\Domains\Purchases\Application\PurchaseDocumentService;
use App\Domains\Purchases\Application\SupplierPaymentReceiptService;
use App\Domains\Purchases\Application\SupplierSettlementService;
use App\Domains\Purchases\Mail\SendSupplierPaymentMail;
use App\Domains\Purchases\Models\SupplierPayment;
use App\Domains\Receivables\Models\PaymentMethod;
use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Facades\Mail;

use function Tests\migrateLrReceiptsSchema;

beforeEach(fn () => purchaseFixtures($this));

function recordedPayment($test, array $overrides = [])
{
    $documents = app(PurchaseDocumentService::class);
    $bill = $documents->saveBill(null, $test->companyId, $test->user->id, purchaseBillPayload($test));

    $payment = app(SupplierSettlementService::class)->recordPayment($test->companyId, $test->user->id, [
        'supplier_id' => $test->supplier->id,
        'currency_id' => $test->currencyId,
        'exchange_rate' => 1,
        'amount' => 120000,
        'payment_date' => '2026-09-02',
        'allocations' => [['bill_id' => $bill->id, 'amount' => 100000]],
        ...$overrides,
    ]);

    return [$payment, $bill];
}

test('a supplier payment carries a hash and renders a receipt PDF', function () {
    [$payment, $bill] = recordedPayment($this);

    expect($payment->unique_hash)->not->toBeEmpty()
        ->and($payment->paymentPdfUrl)->toEndWith('/supplier-payments/pdf/'.$payment->unique_hash);

    $pdf = app(SupplierPaymentReceiptService::class)->getPdfData($payment->fresh());
    expect(strlen($pdf->output()))->toBeGreaterThan(1000);
});

test('the receipt PDF is served by its hash to a member of the company', function () {
    [$payment, $bill] = recordedPayment($this);

    $this->get("/supplier-payments/pdf/{$payment->unique_hash}")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

test('a supplier payment can be edited but not below its allocations', function () {
    [$payment, $bill] = recordedPayment($this);

    $this->putJson("/api/v1/supplier-payments/{$payment->id}", [
        'amount' => 130000,
        'payment_date' => '2026-09-05',
        'reference' => 'CH-42',
        'notes' => 'Amended',
    ])->assertOk();

    $payment = $payment->fresh();
    expect((int) $payment->amount)->toBe(130000)
        ->and($payment->payment_date)->toBe('2026-09-05')
        ->and($payment->reference)->toBe('CH-42')
        ->and($payment->fresh()->available_amount)->toBe(30000);

    // The money allocated to bills is the floor.
    $this->putJson("/api/v1/supplier-payments/{$payment->id}", [
        'amount' => 50000,
        'payment_date' => '2026-09-05',
    ])->assertStatus(422);
});

test('deleting a supplier payment gives its allocations back to the bills', function () {
    [$payment, $bill] = recordedPayment($this);
    expect((int) $bill->fresh()->due_amount)->toBe(0);

    $this->deleteJson("/api/v1/supplier-payments/{$payment->id}")->assertOk();

    expect(SupplierPayment::find($payment->id))->toBeNull()
        ->and((int) $bill->fresh()->due_amount)->toBe(100000);
});

test('a supplier payment receipt can be emailed', function () {
    Mail::fake();

    [$payment, $bill] = recordedPayment($this);

    $this->postJson("/api/v1/supplier-payments/{$payment->id}/send", [
        'from' => 'billing@acme.test',
        'to' => 'supplier@acme.test',
        'subject' => 'Your payment receipt',
        'body' => 'Please find your receipt attached.',
    ])->assertOk();

    Mail::assertSent(SendSupplierPaymentMail::class, function ($mail) use ($payment) {
        return $mail->hasTo('supplier@acme.test')
            && $mail->data['payment']['id'] === $payment->id;
    });

    Mail::assertNotQueued(SendSupplierPaymentMail::class);
});

test('a challan payment receipt carries the advance and the final settlement together', function () {
    migrateLrReceiptsSchema();

    $customer = Customer::factory()->create([
        'company_id' => $this->companyId,
    ]);

    // HisabKitab feature — the challan's own payment methods name the modes.
    $advanceMethod = PaymentMethod::create([
        'company_id' => $this->companyId,
        'name' => 'Advance Cash',
    ]);

    $finalMethod = PaymentMethod::create([
        'company_id' => $this->companyId,
        'name' => 'Final Bank Transfer',
    ]);

    $challan = Invoice::create([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'invoice_date' => '2026-11-20',
        'due_date' => '2026-11-20',
        'invoice_number' => 'CH-0001',
        'status' => Invoice::STATUS_VIEWED,
        'paid_status' => Invoice::STATUS_UNPAID,
        'tax_per_item' => 'NO',
        'discount_per_item' => 'NO',
        'template_name' => 'lorry_receipt',
        'customer_id' => $customer->id,
        'company_id' => $this->companyId,
        'currency_id' => $this->currencyId,
        'exchange_rate' => 1,
        'sub_total' => 0,
        'total' => 0,
        'base_total' => 0,
        'due_amount' => 0,
        'base_due_amount' => 0,
        'tax' => 0,
        'base_tax' => 0,
        'discount' => 0,
        'base_discount' => 0,
        'discount_val' => 0,
        'tr_lorry_hire_amount' => 6000000,
        'tr_advance_amount' => 5500000,
        'tr_final_amount_paid' => 500000,
        'tr_received_no_bilties' => '2457,2458',
        // HisabKitab feature — the payment methods off the challan itself.
        'tr_advance_payment_method_id' => $advanceMethod->id,
        'tr_final_payment_method_id' => $finalMethod->id,
    ]);

    app(ChallanSettlementService::class)->sync($challan);
    $challan = $challan->fresh();

    $advance = SupplierPayment::query()->findOrFail($challan->tr_advance_supplier_payment_id);
    $final = SupplierPayment::query()->findOrFail($challan->tr_final_supplier_payment_id);

    // Either receipt tells the whole story: both payments, their modes off
    // the challan, their total, the LR.
    foreach ([$advance, $final] as $receipt) {
        $context = app(SupplierPaymentReceiptService::class)->challanContext($receipt);

        expect($context['challan']->id)->toBe($challan->id)
            ->and(count($context['challanPayments']))->toBe(2)
            ->and($context['challanTotal'])->toBe(6000000)
            ->and(collect($context['challanPayments'])->pluck('payment.id'))->toContain($advance->id, $final->id)
            ->and(strlen(app(SupplierPaymentReceiptService::class)->getPdfData($receipt)->output()))->toBeGreaterThan(1000);
    }

    // The sync carries the challan's payment methods onto the payments, and
    // the receipt names each record's mode from them.
    expect((int) $advance->fresh()->payment_method_id)->toBe($advanceMethod->id)
        ->and((int) $final->fresh()->payment_method_id)->toBe($finalMethod->id);

    $context = app(SupplierPaymentReceiptService::class)->challanContext($final->fresh());
    $modes = collect($context['challanPayments'])->map(fn (array $row): string => (string) $row['method']);

    expect($modes)->toContain('Advance Cash', 'Final Bank Transfer');

    // The receipt squares what the challan came to against what was paid.
    expect($context['totalAmount'])->toBe(6000000)
        ->and($context['totalAmount'] - $context['challanTotal'])->toBe(0);

    // A payment no challan claims has no context.
    $standalone = app(SupplierSettlementService::class)->recordPayment($this->companyId, $this->user->id, [
        'supplier_id' => $this->supplier->id,
        'currency_id' => $this->currencyId,
        'exchange_rate' => 1,
        'amount' => 10000,
        'payment_date' => '2026-09-02',
        'allocations' => [],
    ]);

    expect(app(SupplierPaymentReceiptService::class)->challanContext($standalone))->toBeNull();

    // The old module's way: payments live on the bill with no link on the
    // challan. Either payment's receipt still tells the whole story.
    $challan->forceFill([
        'tr_advance_supplier_payment_id' => null,
        'tr_final_supplier_payment_id' => null,
    ])->saveQuietly();

    $context = app(SupplierPaymentReceiptService::class)->challanContext($final);

    expect(count($context['challanPayments']))->toBe(2)
        ->and($context['challanPayments'][0]['role'])->toBe('advance')
        ->and($context['challanPayments'][1]['role'])->toBe('final')
        ->and($context['challanTotal'])->toBe(6000000);
});
