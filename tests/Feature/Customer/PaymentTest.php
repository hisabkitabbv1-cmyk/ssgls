<?php

namespace Tests\Feature\Customer;

use App\Domains\Contacts\Models\Customer;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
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

test('get customer payments', function () {
    $customer = Auth::guard('customer')->user();

    getJson("api/v1/{$customer->company->slug}/customer/payments?page=1")->assertOk();
});

test('get customer payment', function () {
    $customer = Auth::guard('customer')->user();

    $payment = Payment::factory()->create([
        'customer_id' => $customer->id,
    ]);

    getJson("/api/v1/{$customer->company->slug}/customer/payments/{$payment->id}")
        ->assertOk()
        ->assertJsonMissingPath('data.tds_amount')
        ->assertJsonMissingPath('data.bank_amount')
        ->assertJsonMissingPath('data.allocations.0.tds_amount');
});

test('customer payments can be filtered by an allocated invoice number', function () {
    $customer = Auth::guard('customer')->user();
    $matchingInvoice = Invoice::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
        'invoice_number' => 'INV-MATCH-001',
    ]);
    $otherInvoice = Invoice::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
        'invoice_number' => 'INV-OTHER-002',
    ]);
    $matchingPayment = Payment::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
    ]);
    $otherPayment = Payment::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
    ]);
    $matchingPayment->allocations()->create([
        'invoice_id' => $matchingInvoice->id,
        'amount' => 1000,
        'base_amount' => 1000,
    ]);
    $otherPayment->allocations()->create([
        'invoice_id' => $otherInvoice->id,
        'amount' => 1000,
        'base_amount' => 1000,
    ]);

    getJson("/api/v1/{$customer->company->slug}/customer/payments?invoice_number=MATCH-001")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matchingPayment->id)
        ->assertJsonPath('data.0.allocations.0.invoice.invoice_number', 'INV-MATCH-001');
});

test('transport customer payment exposes bank and deduction settlement breakdowns', function () {
    enableLrReceiptsModule();

    $customer = Auth::guard('customer')->user();
    $invoice = Invoice::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'status' => Invoice::STATUS_SENT,
    ]);
    $payment = Payment::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
        'currency_id' => $invoice->currency_id,
        'exchange_rate' => 1,
        'amount' => 100000,
        'base_amount' => 100000,
        'tds_amount' => 2000,
        'base_tds_amount' => 2000,
        'other_deduction_amount' => 1000,
        'base_other_deduction_amount' => 1000,
    ]);
    $payment->allocations()->create([
        'invoice_id' => $invoice->id,
        'amount' => 97000,
        'base_amount' => 97000,
        'tds_amount' => 2000,
        'base_tds_amount' => 2000,
        'other_deduction_amount' => 1000,
        'base_other_deduction_amount' => 1000,
    ]);

    getJson("/api/v1/{$customer->company->slug}/customer/payments/{$payment->id}")
        ->assertOk()
        ->assertJsonPath('data.amount', 100000)
        ->assertJsonPath('data.bank_amount', 97000)
        ->assertJsonPath('data.tds_amount', 2000)
        ->assertJsonPath('data.other_deduction_amount', 1000)
        ->assertJsonPath('data.total_settlement_amount', 100000)
        ->assertJsonPath('data.allocated_amount', 100000)
        ->assertJsonPath('data.allocated_bank_amount', 97000)
        ->assertJsonPath('data.allocated_tds_amount', 2000)
        ->assertJsonPath('data.allocated_other_deduction_amount', 1000)
        ->assertJsonPath('data.unallocated_amount', 0)
        ->assertJsonPath('data.base_allocated_amount', 100000)
        ->assertJsonPath('data.base_unallocated_amount', 0)
        ->assertJsonPath('data.allocations.0.amount', 97000)
        ->assertJsonPath('data.allocations.0.tds_amount', 2000)
        ->assertJsonPath('data.allocations.0.other_deduction_amount', 1000)
        ->assertJsonPath('data.allocations.0.total_amount', 100000)
        ->assertJsonPath('data.allocations.0.invoice.total', $invoice->total)
        ->assertJsonPath('data.allocations.0.invoice.due_amount', $invoice->due_amount);
});
