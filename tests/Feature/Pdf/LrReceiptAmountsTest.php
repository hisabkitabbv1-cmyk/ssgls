<?php

use App\Domains\Sales\Application\InvoiceService;
use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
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
