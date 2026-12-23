<?php

namespace Tests\Feature\Customer;

use App\Domains\Contacts\Models\Customer;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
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

test('get customer invoices', function () {
    $customer = Auth::guard('customer')->user();

    getJson("api/v1/{$customer->company->slug}/customer/invoices?page=1")->assertOk();
});

test('get customer invoice', function () {
    $customer = Auth::guard('customer')->user();

    $invoice = Invoice::factory()->create([
        'customer_id' => $customer->id,
    ]);

    getJson("/api/v1/{$customer->company->slug}/customer/invoices/{$invoice->id}")
        ->assertOk()
        ->assertJsonMissingPath('data.tds_amount')
        ->assertJsonMissingPath('data.consignment_numbers');

    $this->assertDatabaseHas('invoices', [
        'template_name' => $invoice['template_name'],
        'invoice_number' => $invoice['invoice_number'],
        'sub_total' => $invoice['sub_total'],
        'discount' => $invoice['discount'],
        'customer_id' => $invoice['customer_id'],
        'total' => $invoice['total'],
        'tax' => $invoice['tax'],
    ]);
});

test('transport customer invoices expose actual due amounts without a tds column', function () {
    enableLrReceiptsModule();
    Schema::table('invoice_items', function (Blueprint $table): void {
        $table->string('tr_consignment_number')->nullable();
    });

    $customer = Auth::guard('customer')->user();
    $invoice = Invoice::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'status' => Invoice::STATUS_SENT,
        'total' => 100000,
        'due_amount' => 4000,
        'base_total' => 100000,
        'base_due_amount' => 4000,
    ]);
    foreach (['LR-1001', 'LR-1002', 'LR-1001', null] as $consignmentNumber) {
        InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
            'company_id' => $customer->company_id,
            'tr_consignment_number' => $consignmentNumber,
        ]);
    }

    $payment = Payment::factory()->create([
        'company_id' => $customer->company_id,
        'customer_id' => $customer->id,
        'currency_id' => $invoice->currency_id,
        'exchange_rate' => 1,
        'amount' => 96000,
        'base_amount' => 96000,
        'tds_amount' => 2000,
        'base_tds_amount' => 2000,
    ]);
    $payment->allocations()->create([
        'invoice_id' => $invoice->id,
        'amount' => 94000,
        'base_amount' => 94000,
        'tds_amount' => 2000,
        'base_tds_amount' => 2000,
    ]);

    getJson("api/v1/{$customer->company->slug}/customer/invoices?page=1")
        ->assertOk()
        ->assertJsonPath('data.0.id', $invoice->id)
        ->assertJsonPath('data.0.total', 100000)
        ->assertJsonPath('data.0.due_amount', 4000)
        ->assertJsonPath('data.0.consignment_numbers', ['LR-1001', 'LR-1002'])
        ->assertJsonMissingPath('data.0.tds_amount');

    getJson("/api/v1/{$customer->company->slug}/customer/invoices/{$invoice->id}")
        ->assertOk()
        ->assertJsonPath('data.due_amount', 4000)
        ->assertJsonMissingPath('data.tds_amount');
});
