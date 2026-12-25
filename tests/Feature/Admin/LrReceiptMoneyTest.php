<?php

// HisabKitab feature — an LR receipt is a consignment record. Its freight is
// billed on an invoice receipt, so it never owes anything of its own and no
// money total (aging, dashboard, statement, sales) counts it.

use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Money\Models\Currency;
use App\Domains\Purchases\Models\Supplier;
use App\Domains\Purchases\Models\SupplierPayment;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;
use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function (): void {

    // HisabKitab feature — the receipt behavior under test needs the module on.
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();
    Artisan::call('db:seed', ['--force' => true, '--class' => 'DatabaseSeeder']);
    Artisan::call('db:seed', ['--force' => true, '--class' => 'DemoSeeder']);

    $this->user = User::findOrFail(1);
    $this->company = $this->user->companies()->firstOrFail();
    $this->withHeaders(['company' => $this->company->id]);
    Sanctum::actingAs($this->user, ['*']);
});

function lrPayload(array $overrides = []): array
{
    return Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'tr_net_amount' => 25000,
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'Freight',
                'quantity' => 1,
                'price' => 25000,
                'total' => 25000,
            ]),
        ],
        ...$overrides,
    ]);
}

test('a new LR receipt owes nothing and is not marked paid', function () {
    $id = postJson('api/v1/invoices', lrPayload())->assertOk()->json('data.id');

    $lr = Invoice::findOrFail($id);

    expect((int) $lr->due_amount)->toBe(0)
        ->and((int) $lr->base_due_amount)->toBe(0)
        ->and((int) $lr->tr_docket_charge)->toBe(10000)
        ->and($lr->status)->not->toBe(Invoice::STATUS_COMPLETED)
        ->and($lr->paid_status)->not->toBe(Invoice::STATUS_PAID);
});

test('editing an LR receipt keeps it owing nothing and leaves its status alone', function () {
    $id = postJson('api/v1/invoices', lrPayload())->assertOk()->json('data.id');

    putJson("api/v1/invoices/{$id}", lrPayload([
        'id' => $id,
        'invoice_number' => Invoice::findOrFail($id)->invoice_number,
        'sub_total' => 30000,
        'total' => 30000,
        'items' => [
            InvoiceItem::factory()->raw([
                'name' => 'Freight',
                'quantity' => 1,
                'price' => 30000,
                'total' => 30000,
            ]),
        ],
    ]))->assertOk();

    $lr = Invoice::findOrFail($id);

    expect((int) $lr->total)->toBeGreaterThan(29000)
        ->and((int) $lr->due_amount)->toBe(0)
        ->and($lr->status)->not->toBe(Invoice::STATUS_COMPLETED)
        ->and($lr->paid_status)->not->toBe(Invoice::STATUS_PAID);
});

test('a stale due amount on an LR receipt is kept out of the receivables and the amount due', function () {
    $before = getJson('api/v1/dashboard')->assertOk()->json();

    // Written before the rule existed: a due amount that could never be paid.
    Invoice::factory()->create([
        'company_id' => $this->company->id,
        'type' => Invoice::TYPE_LR_RECEIPT,
        'status' => Invoice::STATUS_SENT,
        'invoice_date' => now()->format('Y-m-d'),
        'due_date' => now()->subDays(40)->format('Y-m-d'),
        'total' => 250000,
        'base_total' => 250000,
        'due_amount' => 250000,
        'base_due_amount' => 250000,
    ]);

    $after = getJson('api/v1/dashboard')->assertOk()->json();

    expect($after['receivables'])->toEqual($before['receivables'])
        ->and((int) $after['total_amount_due'])->toBe((int) $before['total_amount_due'])
        ->and(collect($after['recent_due_invoices'])->pluck('type')->all())->not->toContain(Invoice::TYPE_LR_RECEIPT);
});

test('lorry hire is a credit and the advance paid on it a debit on the party statement', function () {
    // The example: a party owed ₹7,000 hire on a challan and paid ₹3,000
    // advance, so the company still owes ₹4,000.
    $owner = Customer::factory()->create(['company_id' => $this->company->id]);

    $supplier = Supplier::create([
        'company_id' => $this->company->id,
        'name' => 'Owner Ravi',
        'currency_id' => Currency::find(1)->id,
    ]);

    $advance = SupplierPayment::create([
        'company_id' => $this->company->id,
        'supplier_id' => $supplier->id,
        'currency_id' => Currency::find(1)->id,
        'number' => 'SP-RAVI-1',
        'status' => 'OPEN',
        'payment_date' => '2026-12-01',
        'amount' => 300000,
        'base_amount' => 300000,
    ]);

    Invoice::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $owner->id,
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'status' => Invoice::STATUS_VIEWED,
        'invoice_number' => 'CH-RAVI-1',
        'invoice_date' => '2026-12-01',
        'due_date' => '2026-12-01',
        'total' => 700000,
        'base_total' => 700000,
        'due_amount' => 0,
        'base_due_amount' => 0,
        'tr_lorry_hire_amount' => 700000,
        'tr_advance_supplier_payment_id' => $advance->id,
    ]);

    $statement = getJson("api/v1/customers/{$owner->id}/statement?from_date=2026-12-01&to_date=2026-12-31")
        ->assertOk()
        ->json('data');

    expect($statement['entries'])->toHaveCount(2)
        ->and($statement['entries'][0]['entry_type'])->toBe('challan')
        ->and($statement['entries'][0]['credit_amount'])->toBe(700000)
        ->and($statement['entries'][1]['entry_type'])->toBe('challan_payment')
        ->and($statement['entries'][1]['debit_amount'])->toBe(300000)
        ->and($statement['closing_balance'])->toBe(-400000);
});
