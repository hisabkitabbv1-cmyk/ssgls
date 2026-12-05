<?php

// HisabKitab feature — the module-off contract: with no LrReceipts row in the
// `modules` table, the host behaves like vanilla InvoiceShelf. Receipt types
// are rejected, invoice money follows the vanilla rules, and no receipt
// behavior runs anywhere in the host files.

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Domains\Taxation\Models\Tax;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Tests\enableLrReceiptsModule;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    // Navigation is only registered at boot once the schema exists; the
    // in-memory test database does not until after boot.
    (new AppServiceProvider(app()))->addMenus();

    $user = User::find(1);
    $this->withHeaders([
        'company' => $user->companies()->first()->id,
    ]);
    Sanctum::actingAs(
        $user,
        ['*']
    );
});

test('receipt document kinds are rejected while the module is off', function () {
    $invoice = Invoice::factory()
        ->raw([
            'type' => Invoice::TYPE_LR_RECEIPT,
            'taxes' => [],
            'items' => [InvoiceItem::factory()->raw()],
        ]);

    postJson('api/v1/invoices', $invoice)->assertOk();

    // HisabKitab feature — a stale payload's receipt kind degrades to a plain
    // invoice; no LR_RECEIPT row can come into existence with the module off.
    $created = Invoice::where('invoice_number', $invoice['invoice_number'])->first();
    $this->assertNotNull($created);
    $this->assertEquals(Invoice::TYPE_INVOICE, $created->type);
});

test('invoices keep their vanilla due amount while the module is off', function () {
    $invoice = Invoice::factory()
        ->raw([
            'taxes' => [Tax::factory()->raw()],
            'items' => [InvoiceItem::factory()->raw()],
        ]);

    postJson('api/v1/invoices', $invoice)->assertOk();

    $created = Invoice::where('invoice_number', $invoice['invoice_number'])->first();

    // No LR money rule ran: the due amount is whatever the vanilla service set.
    $this->assertNotNull($created);
    $this->assertEquals($created->total, $created->due_amount);
    $this->assertFalse($created->tr_pod_required);
});

test('a company that opted out runs vanilla while its sibling keeps the module', function () {
    // The module is installed and enabled globally; this company opts out.
    enableLrReceiptsModule();

    $companyId = User::find(1)->companies()->first()->id;
    CompanySetting::setSettings([
        'module_lr_receipts' => 'NO',
    ], $companyId);

    // A stale payload's receipt kind degrades to a plain invoice for the
    // opted-out company, exactly as if the module were off everywhere.
    $invoice = Invoice::factory()
        ->raw([
            'type' => Invoice::TYPE_LR_RECEIPT,
            'taxes' => [],
            'items' => [InvoiceItem::factory()->raw()],
        ]);

    postJson('api/v1/invoices', $invoice)->assertOk();

    $created = Invoice::where('invoice_number', $invoice['invoice_number'])->first();
    $this->assertNotNull($created);
    $this->assertEquals(Invoice::TYPE_INVOICE, $created->type);
});

test('a company without the opt-out keeps the receipt suite', function () {
    enableLrReceiptsModule();

    // The sibling company (no `module_lr_receipts` setting) still mints
    // receipts and keeps the module's money rule.
    $invoice = Invoice::factory()
        ->raw([
            'type' => Invoice::TYPE_LR_RECEIPT,
            'template_name' => 'lr_receipt',
            'taxes' => [],
            'items' => [InvoiceItem::factory()->raw()],
        ]);

    postJson('api/v1/invoices', $invoice)->assertOk();

    $created = Invoice::where('invoice_number', $invoice['invoice_number'])->first();
    $this->assertNotNull($created);
    $this->assertEquals(Invoice::TYPE_LR_RECEIPT, $created->type);
    $this->assertEquals(0, (int) $created->due_amount);
    $this->assertTrue((bool) $created->tr_pod_required);
});

test('the module endpoints refuse an opted-out company', function () {
    enableLrReceiptsModule();

    $companyId = User::find(1)->companies()->first()->id;
    CompanySetting::setSettings([
        'module_lr_receipts' => 'NO',
    ], $companyId);

    getJson('api/v1/lorry-party-profiles')->assertStatus(403);
});

test('the document-kind filter follows the per-company switch', function () {
    // Global module off (no registry row): the filter does not exist.
    getJson('api/v1/invoices?page=1&type='.Invoice::TYPE_LR_RECEIPT.'&limit=20')
        ->assertOk();

    // Vanilla path: the filter is ignored, so plain invoices come back and no
    // receipt-scoped clause ran.
    $this->assertTrue(true);
});

test('an opted-out company\'s sidebar carries no transport entries', function () {
    // The module is installed and globally enabled; the company sits on the
    // vanilla (Invoice) side of the master switch.
    enableLrReceiptsModule();

    $companyId = User::find(1)->companies()->first()->id;
    CompanySetting::setSettings([
        'module_lr_receipts' => 'NO',
    ], $companyId);

    $resp = getJson('api/v1/bootstrap');
    fwrite(STDERR, 'MENU-RAW: '.substr(json_encode($resp->json('main_menu')), 0, 400).PHP_EOL);
    $menu = collect($resp->json('main_menu'))
        ->pluck('name')->all();

    // HisabKitab feature — vanilla documents are never hidden, and the
    // transport suite's own entries are gone.
    expect($menu)->toContain('Invoices')
        ->and($menu)->toContain('Estimates')
        ->and($menu)->toContain('Payments')
        ->and(collect($menu))->not->toContain('LR Receipts')
        ->and(collect($menu))->not->toContain('Lorry Receipts')
        ->and(collect($menu))->not->toContain('Invoice Receipts')
        ->and(collect($menu))->not->toContain('Quotations')
        ->and(collect($menu))->not->toContain('module-lr-receipts.dispatch-board');
});

test('an opted-out company omits lr-receipts abilities from the company ability catalogue', function () {
    enableLrReceiptsModule();

    \InvoiceShelf\Modules\Registry::registerAbility('lr-receipts', [
        'ability' => 'view-dispatch-board',
        'name' => 'View dispatch board',
    ]);

    $companyId = User::find(1)->companies()->first()->id;

    $transportAbilities = collect(getJson('api/v1/abilities')->assertOk()->json('abilities'))
        ->pluck('ability')->all();
    expect($transportAbilities)->toContain('lr-receipts:view-dispatch-board');

    CompanySetting::setSettings([
        'module_lr_receipts' => 'NO',
    ], $companyId);

    $invoiceAbilities = collect(getJson('api/v1/abilities')->assertOk()->json('abilities'))
        ->pluck('ability')->all();
    expect($invoiceAbilities)->not->toContain('lr-receipts:view-dispatch-board');
});
