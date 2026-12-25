<?php

// Hisabkitab feature
use App\Domains\Accounts\Models\Company;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Purchases\Application\ChallanSettlementService;
use App\Domains\Purchases\Models\Bill;
use App\Domains\Purchases\Models\Supplier;
use App\Domains\Purchases\Models\SupplierPayment;
use App\Domains\Sales\Models\Invoice;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function () {
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
});

function challan(array $overrides = []): Invoice
{
    $company = Company::first();
    $customer = Customer::factory()->create(['company_id' => $company->id]);

    return Invoice::create([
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
        'company_id' => $company->id,
        'currency_id' => $customer->currency_id,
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
        ...$overrides,
    ]);
}

test('it recomputes the net payable the way the PDF prints it', function () {
    // Hire 60,000 − advance 55,000 + detention 7,000 = 12,000 (₹, stored ×100).
    $challan = challan([
        'tr_lorry_hire_amount' => 6000000,
        'tr_advance_amount' => 5500000,
        'tr_detention_amount' => 700000,
        'tr_net_amount_payable' => 999,
    ]);

    $method = new ReflectionMethod(ChallanSettlementService::class, 'recomputeNetPayable');
    $service = app(ChallanSettlementService::class);

    // HisabKitab feature — the net payable sums the charges without netting
    // the advance (the advance is a payment, not a charge).
    expect($method->invoke($service, $challan))->toBe(6700000)
        ->and($challan->fresh()->tr_net_amount_payable)->toBe(6700000);

    // The two "Less" rows subtract before the floor at zero.
    $challan->forceFill(['tr_less_advance_other_branch_amount' => 1000000])->saveQuietly();
    expect($method->invoke($service, $challan->fresh()))->toBe(5700000);

    $challan->forceFill(['tr_less_deduction_claims_amount' => 500000])->saveQuietly();
    expect($method->invoke($service, $challan->fresh()))->toBe(5200000);
});

test('it posts a challan as a bill with its advance payment and settles it fully', function () {
    $challan = challan([
        'tr_lorry_hire_amount' => 6000000,
        'tr_advance_amount' => 5500000,
        'tr_received_no_bilties' => '2457,2458',
    ]);

    app(ChallanSettlementService::class)->sync($challan);

    $challan = $challan->fresh();
    $bill = Bill::query()->findOrFail($challan->tr_bill_id);

    // Bill total = advance + net payable: the whole debt to the party.
    expect((int) $bill->total)->toBe(6000000)
        ->and($bill->status)->toBe('OPEN')
        ->and($bill->reference)->toBe('Lorry Receipt CH-0001')
        ->and($bill->items)->toHaveCount(1)
        ->and($bill->items->first()->description)->toBe('Lorry Charges — LR 2457,2458')
        ->and($challan->tr_advance_supplier_payment_id)->not->toBeNull();

    $advance = SupplierPayment::query()->findOrFail($challan->tr_advance_supplier_payment_id);
    expect((int) $advance->amount)->toBe(5500000)
        ->and((int) $bill->fresh()->due_amount)->toBe(500000);

    // Damage raises what the party is owed: the bill grows, the advance keeps
    // its allocation, and the due picks up the enlarged net payable.
    $challan->forceFill(['tr_detention_amount' => 700000])->saveQuietly();
    app(ChallanSettlementService::class)->sync($challan->fresh());

    $bill = $bill->fresh();
    expect((int) $bill->total)->toBe(6700000)
        ->and((int) $bill->due_amount)->toBe(1200000);

    // The final payment settles the bill exactly — no leftover advance.
    $challan->forceFill(['tr_final_amount_paid' => 1200000])->saveQuietly();
    app(ChallanSettlementService::class)->sync($challan->fresh());

    $bill = $bill->fresh();
    $final = SupplierPayment::query()->findOrFail($challan->fresh()->tr_final_supplier_payment_id);

    expect((int) $final->amount)->toBe(1200000)
        ->and((int) $bill->due_amount)->toBe(0);
});

test('it re-allocates when the challan shrinks instead of over-allocating the bill', function () {
    $challan = challan([
        'tr_lorry_hire_amount' => 6000000,
        'tr_advance_amount' => 5500000,
    ]);

    $service = app(ChallanSettlementService::class);
    $service->sync($challan);

    $bill = Bill::query()->findOrFail($challan->fresh()->tr_bill_id);

    // Remove the damage and shrink the hire: the bill may not drop below what
    // is already allocated to it.
    $challan->forceFill(['tr_lorry_hire_amount' => 2000000])->saveQuietly();
    $service->sync($challan->fresh());

    $bill = $bill->fresh();
    $allocated = (int) $bill->paymentAllocations()->sum('amount');

    expect((int) $bill->total)->toBeGreaterThanOrEqual($allocated)
        ->and((int) $bill->due_amount)->toBeGreaterThanOrEqual(0);
});

test('it resolves the supplier from the party profile and remembers the link', function () {
    $company = Company::first();
    $challan = challan(['tr_lorry_hire_amount' => 6000000]);

    DB::table('tr_lorry_party_profiles')->insert([
        'company_id' => $company->id,
        'customer_id' => $challan->customer_id,
        'type' => 'OWNER',
        'name' => 'KARNATAKA ROAD CARRIERS',
        'phone' => '9876543210',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $service = app(ChallanSettlementService::class);
    $supplier = $service->resolveSupplier($challan->fresh());

    expect($supplier->name)->toBe('KARNATAKA ROAD CARRIERS')
        ->and($supplier->phone)->toBe('9876543210')
        ->and(DB::table('tr_lorry_party_profiles')->where('customer_id', $challan->customer_id)->value('supplier_id'))
        ->toBe($supplier->id);

    // The second challan of the same party reuses the same supplier.
    $other = challan(['customer_id' => $challan->customer_id]);
    expect($service->resolveSupplier($other->fresh())->id)->toBe($supplier->id);
});

test('it names the supplier after the receipt when nothing is known about the party', function () {
    $challan = challan(['tr_lorry_hire_amount' => 6000000]);

    $supplier = app(ChallanSettlementService::class)->resolveSupplier($challan->fresh());

    expect($supplier)->toBeInstanceOf(Supplier::class)
        ->and($supplier->name)->toBe('LR CH-0001');
});

test('it never records money the bill already carries a second time', function () {
    $challan = challan([
        'tr_lorry_hire_amount' => 6000000,
        'tr_advance_amount' => 5500000,
    ]);

    $service = app(ChallanSettlementService::class);
    $service->sync($challan);

    $challan = $challan->fresh();
    $bill = Bill::query()->findOrFail($challan->tr_bill_id);

    // Re-syncing while the payment stays linked changes nothing.
    $service->sync($challan->fresh());

    expect((int) $bill->fresh()->due_amount)->toBe(500000)
        ->and($bill->paymentAllocations()->count())->toBe(1);

    // Losing the challan's link to its payment — the legacy-import case —
    // must not make a re-sync record the same advance a second time: the
    // money is already on the bill.
    $challan->forceFill([
        'tr_advance_supplier_payment_id' => null,
        'tr_final_supplier_payment_id' => null,
    ])->saveQuietly();

    $service->sync($challan->fresh());

    expect($challan->fresh()->tr_advance_supplier_payment_id)->toBeNull()
        ->and((int) $bill->fresh()->due_amount)->toBe(500000)
        ->and($bill->paymentAllocations()->count())->toBe(1);

    // A payment whose money is no longer on the challan comes back off the
    // ledger entirely: released from the bill and removed.
    $other = challan([
        'tr_lorry_hire_amount' => 6000000,
        'tr_advance_amount' => 5500000,
    ]);

    $service->sync($other);

    $other = $other->fresh();
    $otherBill = Bill::query()->findOrFail($other->tr_bill_id);
    $paymentId = $other->tr_advance_supplier_payment_id;

    $other->forceFill(['tr_advance_amount' => 0])->saveQuietly();
    $service->sync($other->fresh());

    expect($other->fresh()->tr_advance_supplier_payment_id)->toBeNull()
        ->and(SupplierPayment::query()->find($paymentId))->toBeNull()
        ->and($otherBill->fresh()->paymentAllocations()->count())->toBe(0)
        ->and((int) $otherBill->fresh()->total)->toBe(6000000)
        ->and((int) $otherBill->fresh()->due_amount)->toBe(6000000);
});

test('it releases and voids the bill when the challan is deleted', function () {
    $challan = challan([
        'tr_lorry_hire_amount' => 6000000,
        'tr_advance_amount' => 5500000,
    ]);

    app(ChallanSettlementService::class)->sync($challan);

    $challan = $challan->fresh();
    $bill = Bill::query()->findOrFail($challan->tr_bill_id)->fresh();

    app(ChallanSettlementService::class)->detach($challan);

    expect($bill->fresh()->status)->toBe('VOID')
        ->and($bill->fresh()->paymentAllocations()->count())->toBe(0);
});
