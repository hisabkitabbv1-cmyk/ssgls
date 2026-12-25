<?php

use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Address;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Sales\Application\InvoiceService;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;

use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function () {
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();

    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
});

function lrParty(string $name, string $phone, string $gst, string $street, string $city): Customer
{
    $customer = Customer::factory()->create([
        'name' => $name,
        'phone' => $phone,
        'tax_id' => $gst,
    ]);

    Address::factory()->create([
        'customer_id' => $customer->id,
        'type' => Address::BILLING_TYPE,
        'address_street_1' => $street,
        'city' => $city,
        'phone' => $phone,
    ]);

    return $customer->fresh();
}

test('the LR receipt prints the consignee name, address, phone and GST like the consignor', function () {
    $consignor = lrParty('Techfab Consignor', '6355071130', 'GSTCONSIGNOR1', '18 Plot Road', 'Silvassa');
    $consignee = lrParty('Delivery Party Pvt Ltd', '9988776655', 'GSTCONSIGNEE2', '42 Market Lane', 'Surat');

    $lr = Invoice::factory()->create([
        'company_id' => $consignor->company_id,
        'customer_id' => $consignor->id,
        'consignee_customer_id' => $consignee->id,
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => 'LR-PDF-1',
    ]);

    request()->query->set('preview', true);
    $html = app(InvoiceService::class)->getPdfData($lr)->render();

    expect($html)
        ->toContain('TECHFAB CONSIGNOR')
        ->toContain('18 PLOT ROAD')
        ->toContain('GSTCONSIGNOR1')
        ->toContain('DELIVERY PARTY PVT LTD')
        ->toContain('42 MARKET LANE')
        ->toContain('GSTCONSIGNEE2')
        ->toContain('9988776655');
});

test('a consignee chosen on the LR form is saved and printed', function () {
    $consignor = lrParty('Techfab Consignor', '6355071130', 'GSTCONSIGNOR1', '18 Plot Road', 'Silvassa');
    $consignee = lrParty('Delivery Party Pvt Ltd', '9988776655', 'GSTCONSIGNEE2', '42 Market Lane', 'Surat');

    $user = User::findOrFail(1);
    $this->withHeaders(['company' => $user->companies()->firstOrFail()->id]);
    Sanctum::actingAs($user, ['*']);

    $id = Pest\Laravel\postJson('api/v1/invoices', Invoice::factory()->raw([
        'customer_id' => $consignor->id,
        'consignee_customer_id' => $consignee->id,
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'items' => [InvoiceItem::factory()->raw([
            'name' => 'Freight', 'quantity' => 1, 'price' => 25000, 'total' => 25000,
        ])],
    ]))->assertOk()->json('data.id');

    expect(Invoice::findOrFail($id)->consignee_customer_id)->toBe($consignee->id);

    request()->query->set('preview', true);
    $html = app(InvoiceService::class)->getPdfData(Invoice::findOrFail($id))->render();

    expect($html)->toContain('DELIVERY PARTY PVT LTD')->toContain('42 MARKET LANE');
});
