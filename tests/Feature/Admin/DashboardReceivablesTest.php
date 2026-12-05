<?php

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;
use function Tests\enableLrReceiptsModule;

beforeEach(function () {
    // HisabKitab feature — the receipt behavior under test needs the module on.
    enableLrReceiptsModule();

    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    Carbon::setTestNow('2026-06-15 10:00:00');

    $user = User::find(1);
    $this->companyId = $user->companies()->first()->id;
    $this->withHeaders(['company' => $this->companyId]);
    Sanctum::actingAs($user, ['*']);
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * An issued invoice owing $baseDue in the company currency, due on $dueDate.
 */
function dashboardReceivable(?string $dueDate, int $baseDue, array $overrides = []): Invoice
{
    return Invoice::factory()->create(array_merge([
        'status' => Invoice::STATUS_SENT,
        'type' => Invoice::TYPE_INVOICE,
        'due_date' => $dueDate,
        'due_amount' => $baseDue,
        'base_due_amount' => $baseDue,
    ], $overrides));
}

function dashboardReceivables(): array
{
    return getJson('api/v1/dashboard')->assertOk()->json('receivables');
}

test('the dashboard splits what is owed into overdue, due soon and due later', function () {
    $before = dashboardReceivables();

    dashboardReceivable('2026-06-14', 1000);              // yesterday: overdue
    dashboardReceivable('2026-03-01', 2500);              // months late: overdue
    dashboardReceivable('2026-06-15', 400);               // due today: not overdue yet
    dashboardReceivable('2026-07-15', 700);               // day 30: still "soon"
    dashboardReceivable('2026-07-16', 900);               // day 31: later
    dashboardReceivable(null, 300);                       // no due date: later

    $after = dashboardReceivables();

    expect($after['overdue'] - $before['overdue'])->toBe(3500)
        ->and($after['overdue_count'] - $before['overdue_count'])->toBe(2)
        ->and($after['due_soon'] - $before['due_soon'])->toBe(1100)
        ->and($after['due_later'] - $before['due_later'])->toBe(1200)
        ->and($after['outstanding'] - $before['outstanding'])->toBe(5800)
        ->and($after['outstanding_count'] - $before['outstanding_count'])->toBe(6);
});

test('drafts, settled invoices and credit notes are not receivables', function () {
    $before = dashboardReceivables();

    dashboardReceivable('2026-06-01', 5000, ['status' => Invoice::STATUS_DRAFT]);
    dashboardReceivable('2026-06-01', 0, ['paid_status' => Invoice::STATUS_PAID]);
    dashboardReceivable('2026-06-01', 800, ['type' => Invoice::TYPE_CREDIT_NOTE]);

    expect(dashboardReceivables())->toEqual($before);
});

test('a partly paid invoice counts what is still owed, in the company currency', function () {
    $before = dashboardReceivables();

    // 1,000.00 in the customer's currency at a rate of 1.25 leaves 1,250.00
    // owed in the company's; the dashboard speaks the company's currency.
    dashboardReceivable('2026-06-01', 125000, [
        'paid_status' => Invoice::STATUS_PARTIALLY_PAID,
        'due_amount' => 100000,
        'exchange_rate' => 1.25,
    ]);

    $after = dashboardReceivables();

    expect($after['overdue'] - $before['overdue'])->toBe(125000);
});

test('another company\'s invoices stay out of the figures', function () {
    $before = dashboardReceivables();

    $other = Company::factory()->create();
    dashboardReceivable('2026-06-01', 9000, ['company_id' => $other->id]);

    expect(dashboardReceivables())->toEqual($before);
});

// HisabKitab feature — only invoice receipts and plain invoices count toward
// customer receivables; an LR receipt is a consignment note whose freight is
// billed on an invoice receipt, and a challan sits on the purchases side.
test('customer invoice receipts are receivables while lr receipts stay out', function () {
    $before = dashboardReceivables();

    dashboardReceivable('2026-06-14', 1500, ['type' => Invoice::TYPE_INVOICE_RECEIPT]);
    dashboardReceivable('2026-06-14', 2500, ['type' => Invoice::TYPE_LR_RECEIPT]);

    $after = dashboardReceivables();

    expect($after['overdue'] - $before['overdue'])->toBe(1500)
        ->and($after['overdue_count'] - $before['overdue_count'])->toBe(1)
        ->and($after['outstanding'] - $before['outstanding'])->toBe(1500);
});

test('a challan stays out of the receivables, the counts and the sales', function () {
    $before = getJson('api/v1/dashboard')->assertOk()->json();

    // A challan carrying lorry hire, and — were any of it mishandled — a due
    // amount too, which the settlement service keeps at zero in real use.
    Invoice::factory()->create([
        'status' => Invoice::STATUS_SENT,
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'due_date' => '2026-06-01',
        'due_amount' => 500000,
        'base_due_amount' => 500000,
        'total' => 500000,
        'base_total' => 500000,
    ]);

    $after = getJson('api/v1/dashboard')->assertOk()->json();

    expect($after['receivables'])->toEqual($before['receivables'])
        ->and($after['total_amount_due'])->toEqual($before['total_amount_due'])
        ->and($after['total_invoice_count'])->toEqual($before['total_invoice_count'])
        ->and((int) $after['total_sales'])->toBe((int) $before['total_sales']);
});

test('a challan is not among the recent due invoices', function () {
    $challan = Invoice::factory()->create([
        'status' => Invoice::STATUS_SENT,
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'due_date' => '2026-06-01',
        'due_amount' => 700000,
        'base_due_amount' => 700000,
        'total' => 700000,
        'base_total' => 700000,
    ]);

    $recent = getJson('api/v1/dashboard')->assertOk()->json('recent_due_invoices');

    expect(collect($recent)->pluck('id'))->not->toContain($challan->id);
});

test('the recent due list keeps the receipts out', function () {
    // HisabKitab feature — the bottom card shows the documents that still
    // have money coming. LR receipts (and challans) are not receivables: the
    // hire money sits on the purchases side, so a due plain invoice reaches
    // the card and a due LR receipt never does.
    $invoice = dashboardReceivable('2026-06-01', 800, ['type' => Invoice::TYPE_INVOICE]);
    $lrReceipt = dashboardReceivable('2026-06-01', 900, ['type' => Invoice::TYPE_LR_RECEIPT]);

    $recent = collect(getJson('api/v1/dashboard')->assertOk()->json('recent_due_invoices'));

    expect($recent->pluck('id'))->toContain($invoice->id)
        ->and($recent->pluck('id'))->not->toContain($lrReceipt->id);
});

test('a customer-facing receipt counts in its own kind, not the invoice count', function () {
    // [Hisabkitabb feature v1] the dashboard carries one count per document
    // kind, so an LR receipt raises the LR count and an invoice receipt the
    // invoice-receipt count, and neither touches the plain invoice count.
    $before = getJson('api/v1/dashboard')->assertOk()->json();

    dashboardReceivable('2026-06-01', 1000, ['type' => Invoice::TYPE_LR_RECEIPT]);
    dashboardReceivable('2026-06-01', 1000, ['type' => Invoice::TYPE_INVOICE_RECEIPT]);
    Invoice::factory()->create([
        'status' => Invoice::STATUS_SENT,
        'type' => Invoice::TYPE_INVOICE,
        'due_date' => '2026-06-01',
        'due_amount' => 1000,
        'base_due_amount' => 1000,
    ]);

    $after = getJson('api/v1/dashboard')->assertOk()->json();

    expect($after['total_lr_receipt_count'])->toBe($before['total_lr_receipt_count'] + 1)
        ->and($after['total_invoice_receipt_count'])->toBe($before['total_invoice_receipt_count'] + 1)
        ->and($after['total_invoice_count'])->toBe($before['total_invoice_count'] + 1)
        ->and($after['total_lorry_receipt_count'])->toBe($before['total_lorry_receipt_count']);
});
