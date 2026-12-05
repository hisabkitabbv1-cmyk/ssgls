<?php

// Hisabkitabb v1 — the LR dispatch board: stages follow the records.

use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\LrReceipts\Application\LrDispatchService;
use Modules\LrReceipts\Models\LrDispatchEvent;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Tests\enableLrReceiptsModule;

beforeEach(function () {
    // HisabKitab feature — the receipt behavior under test needs the module on.
    enableLrReceiptsModule();

    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $user = User::find(1);
    $this->companyId = $user->companies()->first()->id;
    $this->withHeaders(['company' => $this->companyId]);
    Sanctum::actingAs($user, ['*']);

    Storage::fake('local');
    Storage::fake('public');
});

/** An LR receipt saved through the API. Hisabkitabb v1. */
function dispatchLr(string $number): Invoice
{
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => $number,
        'items' => [InvoiceItem::factory()->raw([
            'name' => 'Consignment', 'quantity' => 1, 'price' => 50000, 'total' => 50000,
            'tr_from_name' => 'Pune', 'tr_to_name' => 'Delhi',
        ])],
    ]))->assertOk();

    return Invoice::query()->where('invoice_number', $number)->where('type', Invoice::TYPE_LR_RECEIPT)->firstOrFail();
}

/** A lorry receipt that carries the given LR numbers. Hisabkitabb v1. */
function dispatchLorry(string $lrNumbers): array
{
    return postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'tr_received_no_bilties' => $lrNumbers,
        'tr_lorry_no' => 'KA01LW'.random_int(1000, 9999),
        'items' => [],
    ]))->assertOk()->json('data');
}

/** @return list<string> the LR numbers in one column */
function columnNumbers(array $board, string $status): array
{
    $column = collect($board)->firstWhere('status', $status);

    return collect($column['cards'])->pluck('number')->all();
}

function boardNow(): array
{
    return getJson('api/v1/lr-dispatch/board')->assertOk()->json('data');
}

test('a new LR receipt starts on the board as booked', function () {
    dispatchLr('DB-1001');

    $board = boardNow();

    expect(collect($board)->pluck('status')->all())->toBe(['BOOKED', 'IN_TRANSIT', 'DELIVERED', 'SETTLED'])
        ->and(columnNumbers($board, 'BOOKED'))->toBe(['DB-1001']);
});

test('an LR moves to in transit when a lorry receipt carries it', function () {
    dispatchLr('DB-2001');

    dispatchLorry('DB-2001');

    $board = boardNow();

    expect(columnNumbers($board, 'IN_TRANSIT'))->toBe(['DB-2001'])
        ->and(columnNumbers($board, 'BOOKED'))->toBe([]);
});

test('every LR on one lorry receipt moves to in transit together', function () {
    foreach (['DB-3001', 'DB-3002', 'DB-3003', 'DB-3004', 'DB-3005'] as $number) {
        dispatchLr($number);
    }

    dispatchLorry('DB-3001, DB-3002, DB-3003, DB-3004, DB-3005');

    expect(columnNumbers(boardNow(), 'IN_TRANSIT'))->toHaveCount(5);
});

test('an LR moves to delivered when its POD is attached', function () {
    $lr = dispatchLr('DB-4001');
    dispatchLorry('DB-4001');

    $this->post("api/v1/invoices/{$lr->id}/pod", [
        'file' => UploadedFile::fake()->create('pod.pdf', 20, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertCreated();

    expect(columnNumbers(boardNow(), 'DELIVERED'))->toBe(['DB-4001']);
});

test('an LR settles when its POD is in and its invoice receipt is paid', function () {
    $lr = dispatchLr('DB-5001');

    $receipt = postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'items' => [InvoiceItem::factory()->raw([
            'name' => 'DB-5001', 'quantity' => 1, 'price' => 50000, 'total' => 50000, 'tr_consignment_number' => 'DB-5001',
        ])],
    ]))->assertOk()->json('data');

    $this->post("api/v1/invoices/{$lr->id}/pod", [
        'file' => UploadedFile::fake()->create('pod.pdf', 20, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertCreated();

    expect(columnNumbers(boardNow(), 'DELIVERED'))->toBe(['DB-5001']);

    Invoice::query()->whereKey($receipt['id'])->update(['due_amount' => 0]);

    expect(columnNumbers(boardNow(), 'SETTLED'))->toBe(['DB-5001']);
});

test('an LR returns to booked when its lorry receipt is deleted', function () {
    dispatchLr('DB-6001');
    $lorry = dispatchLorry('DB-6001');

    postJson('api/v1/invoices/delete', ['ids' => [$lorry['id']]])->assertOk();

    expect(columnNumbers(boardNow(), 'BOOKED'))->toBe(['DB-6001']);
});

test('every stage change is recorded with where it came from and went to', function () {
    $lr = dispatchLr('DB-7001');
    boardNow();
    dispatchLorry('DB-7001');
    boardNow();

    $events = LrDispatchEvent::query()->where('invoice_id', $lr->id)->orderBy('id')->get();

    expect($events->pluck('to_status')->all())->toBe(['BOOKED', 'IN_TRANSIT'])
        ->and($events->pluck('from_status')->all())->toBe([null, 'BOOKED']);
});

test('a card shows its route, parties, lorry, billing and POD state', function () {
    $lr = dispatchLr('DB-8001');

    $card = collect(boardNow()[0]['cards'])->firstWhere('id', $lr->id);

    expect($card)->toMatchArray([
        'number' => 'DB-8001',
        'from' => 'Pune',
        'to' => 'Delhi',
        'lorry_numbers' => [],
        'billed_on' => null,
        'has_pod' => false,
    ]);
});

test('every new LR receipt requires a POD, even when the request says otherwise', function () {
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => 'DB-9001',
        'tr_pod_required' => false,
        'items' => [InvoiceItem::factory()->raw(['name' => 'Consignment', 'quantity' => 1, 'price' => 1000, 'total' => 1000])],
    ]))->assertOk();

    expect(Invoice::query()->where('invoice_number', 'DB-9001')->value('tr_pod_required'))->toBeTrue();
});

/** Move an LR's stage date back, as if it had sat in its stage for the given days. */
function stageAgedDays(Invoice $lr, int $days): void
{
    DB::table('lr_dispatch_entries')->where('invoice_id', $lr->id)
        ->update(['stage_changed_at' => now()->subDays($days)]);
}

/** @return array<string, mixed> the card for one LR on the board */
function cardFor(Invoice $lr): array
{
    foreach (boardNow() as $column) {
        foreach ($column['cards'] as $card) {
            if ($card['id'] === $lr->id) {
                return $card;
            }
        }
    }

    throw new RuntimeException("LR {$lr->invoice_number} is not on the board");
}

test('an LR with no lorry for three days is flagged', function () {
    $lr = dispatchLr('F-1001');
    boardNow();
    stageAgedDays($lr, 3);

    expect(cardFor($lr))->toMatchArray(['flags' => ['no_lorry'], 'needs_attention' => true]);
});

test('an LR with no lorry for two days is not flagged yet', function () {
    $lr = dispatchLr('F-1002');
    boardNow();
    stageAgedDays($lr, 2);

    expect(cardFor($lr))->toMatchArray(['flags' => [], 'needs_attention' => false]);
});

test('an LR in transit for three days with no POD is flagged', function () {
    $lr = dispatchLr('F-1003');
    dispatchLorry('F-1003');
    boardNow();
    stageAgedDays($lr, 3);

    expect(cardFor($lr)['flags'])->toBe(['pod_missing']);
});

test('a delivered LR with no invoice receipt is flagged as not invoiced', function () {
    $lr = dispatchLr('F-1004');
    dispatchLorry('F-1004');
    $this->post("api/v1/invoices/{$lr->id}/pod", [
        'file' => UploadedFile::fake()->create('pod.pdf', 20, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertCreated();

    expect(cardFor($lr)['flags'])->toBe(['not_invoiced']);
});

test('an LR whose invoice receipt is past its due date is flagged as overdue', function () {
    $lr = dispatchLr('F-1005');
    postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'template_name' => 'invoice_receipt',
        'due_date' => '2020-01-31',
        'items' => [InvoiceItem::factory()->raw([
            'name' => 'F-1005', 'quantity' => 1, 'price' => 50000, 'total' => 50000, 'tr_consignment_number' => 'F-1005',
        ])],
    ]))->assertOk();

    expect(cardFor($lr)['flags'])->toContain('invoice_overdue');
});

test('payment mode is read from its words, whatever the spelling', function () {
    $service = app(LrDispatchService::class);

    expect($service->paymentMode('TO PAY'))->toBe('TO_PAY')
        ->and($service->paymentMode('To Be Billed'))->toBe('TO_BE_BILLED')
        ->and($service->paymentMode('TO BE BILLED AT'))->toBe('TO_BE_BILLED')
        ->and($service->paymentMode(null))->toBeNull();
});

test('a card carries its payment mode and consignor id for filtering', function () {
    $lr = dispatchLr('F-2001');

    expect(cardFor($lr))->toMatchArray([
        'consignor_id' => $lr->customer_id,
        'payment_mode' => null,
    ]);
});
