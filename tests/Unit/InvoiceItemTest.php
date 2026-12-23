<?php

use App\Domains\Catalog\Models\Item;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
});

test('invoice item transport text is always uppercase when read', function () {
    $item = new InvoiceItem;
    $values = [
        'tr_truck_no' => 'gj01ab1234',
        'tr_from_name' => 'hubli',
        'tr_to_name' => 'bangalore',
        'tr_party_inv_no' => 'party-inv-42',
    ];

    foreach ($values as $field => $value) {
        $item->setAttribute($field, $value);

        expect($item->getAttribute($field))->toBe(mb_strtoupper($value, 'UTF-8'));
    }

    $item->tr_truck_no = null;

    expect($item->tr_truck_no)->toBeNull();
});

test('invoice item belongs to invoice', function () {
    $invoiceItem = InvoiceItem::factory()->forInvoice()->create();

    $this->assertTrue($invoiceItem->invoice()->exists());
});

test('invoice item belongs to item', function () {
    $invoiceItem = InvoiceItem::factory()->create([
        'item_id' => Item::factory(),
        'invoice_id' => Invoice::factory(),
    ]);

    $this->assertTrue($invoiceItem->item()->exists());
});

test('invoice item has many taxes', function () {
    $invoiceItem = InvoiceItem::factory()->hasTaxes(5)->create([
        'invoice_id' => Invoice::factory(),
    ]);

    $this->assertCount(5, $invoiceItem->taxes);

    $this->assertTrue($invoiceItem->taxes()->exists());
});
