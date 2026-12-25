<?php

use App\Domains\Sales\Application\InvoiceService;
use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Facades\Artisan;

use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function () {
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();

    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
});

function renderLrHtml(array $overrides): string
{
    $lr = Invoice::factory()->create([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => 'LR-AMT-'.uniqid(),
        ...$overrides,
    ]);

    request()->query->set('preview', true);

    return app(InvoiceService::class)->getPdfData($lr)->render();
}

test('the LR receipt prints goods value and freight charges in rupees, not paise', function () {
    // Money is stored in paise: Rs. 50,000 goods value, Rs. 100 basic freight.
    $html = renderLrHtml([
        'tr_goods_value' => 5000000,
        'tr_basic_freight' => 10000,
    ]);

    expect($html)
        ->toContain('>50000</span>')
        ->not->toContain('5000000')
        ->toContain('>100</td>')
        ->not->toContain('>10000</td>');
});

test('the LR receipt net amount is the sum of the charges in paise, shown once in rupees', function () {
    // Basic freight Rs. 100 + docket Rs. 100 (the default) = Rs. 200 net.
    $html = renderLrHtml([
        'tr_basic_freight' => 10000,
        'tr_net_amount' => 10000,
    ]);

    expect($html)
        ->toContain('200.00')
        ->not->toContain('20,000.00')
        ->not->toContain('2,000.00');
});

test('invoice receipt custom money is minor units and prints in rupees', function (): void {
    $receipt = Invoice::factory()->create([
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'total' => 15000,
    ]);

    $receipt->items()->create([
        'company_id' => $receipt->company_id,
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
    ]);

    request()->query->set('preview', true);
    $html = app(InvoiceService::class)->getPdfData($receipt)->render();

    expect($html)
        ->toContain('>100</td>')
        ->toContain('>50</td>')
        ->toContain('150.00')
        ->not->toContain('>10000</td>')
        ->not->toContain('>5000</td>');
});

test('the LR receipt renders long party invoice numbers without truncation', function () {
    $html = renderLrHtml([
        'tr_party_invoice_no' => '12345678',
        'tr_goods_value' => 2500000,
    ]);

    expect($html)
        ->toContain('>12345678</span>')
        ->toContain('>25000</span>')
        ->toContain('goods-val-cell');
});
