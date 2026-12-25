<?php

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Purchases\Application\ChallanSettlementService;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Platform\Audit\Models\AuditEvent;
use App\Platform\Notifications\AppNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use InvoiceShelf\Modules\Registry;
use Laravel\Sanctum\Sanctum;
use Modules\LrReceipts\Models\LrDispatchEntry;
use Modules\LrReceipts\Support\Abilities;
use Silber\Bouncer\BouncerFacade;

use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

beforeEach(function (): void {
    migrateLrReceiptsSchema();
    enableLrReceiptsModule();
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
    $this->user = User::find(1);
    $this->company = $this->user->companies()->first();
    $this->withHeaders(['company' => $this->company->id]);
    Sanctum::actingAs($this->user, ['*']);
    Storage::fake('local');
});

function workspaceLr(string $number, string $date, int $total = 50000): array
{
    test()->postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LR_RECEIPT,
        'template_name' => 'lr_receipt',
        'invoice_number' => $number,
        'invoice_date' => $date,
        'tr_mode_of_payment' => 'To Pay',
        'total' => $total,
        'sub_total' => $total,
        'items' => [InvoiceItem::factory()->raw([
            'name' => 'Consignment', 'quantity' => 1, 'price' => $total, 'total' => $total,
            'tr_from_name' => 'Hubli', 'tr_to_name' => 'Pune',
        ])],
    ]))->assertOk();
    $lr = Invoice::query()->where('invoice_number', $number)->where('type', Invoice::TYPE_LR_RECEIPT)->firstOrFail();

    return ['id' => $lr->id, 'number' => $number, 'from' => 'Hubli', 'to' => 'Pune'];
}

test('workspace exposes only operational cards trips and document links without manual stages', function (): void {
    $lr = workspaceLr('WS-001', '2026-11-10');
    $lorryResponse = $this->postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'invoice_number' => 'WS-TRIP-001',
        'invoice_date' => '2026-11-11',
        'tr_lorry_no' => 'KA25W1001',
        'tr_owner_name' => 'Fleet Owner',
        'tr_lorry_hire_amount' => 50000,
        'tr_received_no_bilties' => 'WS-001',
        'items' => [],
    ]), ['company' => $this->company->id]);
    $lorryResponse->assertOk();
    $lorry = Invoice::query()->findOrFail($lorryResponse->json('data.id'));
    app(ChallanSettlementService::class)->sync($lorry->fresh());
    $this->post("api/v1/invoices/{$lr['id']}/pod", ['file' => UploadedFile::fake()->image('pod.jpg')], ['Accept' => 'application/json'])->assertCreated();
    $receipt = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => Invoice::find($lr['id'])->customer_id,
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'invoice_number' => 'WS-IR-001',
        'invoice_date' => '2026-11-12',
        'total' => 50000,
        'due_amount' => 10000,
        'due_date' => '2026-11-20',
    ]);
    InvoiceItem::factory()->create([
        'invoice_id' => $receipt->id,
        'company_id' => $this->company->id,
        'name' => 'Freight', 'quantity' => 1, 'price' => 50000, 'total' => 50000,
        'source_lr_invoice_id' => $lr['id'],
    ]);

    $response = $this->getJson('api/v1/lr-dispatch/workspace', ['company' => $this->company->id]);
    $response->assertOk()
        ->assertJsonMissingPath('data.finance')
        ->assertJsonMissingPath('data.lanes')
        ->assertJsonMissingPath('data.summary.customer_due')
        ->assertJsonMissingPath('data.summary.recognized_revenue');
    $card = collect($response->json('data.columns'))->flatMap(fn (array $column): array => $column['cards'])->firstWhere('id', $lr['id']);
    expect($card['links']['related'])->toBe("/admin/modules/lr-receipts/dispatch-board/{$lr['id']}/related-documents")
        ->and($card['lorry_ids'])->toBe([$lorry->id])
        ->and($card)->not->toHaveKey('recognized_revenue')
        ->and($card)->not->toHaveKey('customer_due')
        ->and($card)->not->toHaveKey('owner_cost')
        ->and($card)->not->toHaveKey('contribution')
        ->and($response->json('data.trips.0.lr_count'))->toBe(1)
        ->and($response->json('data.trips.0.pod_count'))->toBe(1)
        ->and($response->json('data.trips.0'))->not->toHaveKey('owner_due');
    expect(AuditEvent::query()->where('subject_id', $lr['id'])->where('action', 'dispatch_status_changed')->exists())->toBeTrue()
        ->and(AuditEvent::query()->where('subject_id', $lr['id'])->where('action', 'pod_submitted')->exists())->toBeTrue();
});

test('follow up assignment overdue state timeline and resolution are operational only', function (): void {
    $lr = workspaceLr('WS-FOLLOW-001', '2026-11-10');
    $this->putJson("api/v1/lr-dispatch/lrs/{$lr['id']}/follow-up", [
        'assigned_to' => $this->user->id,
        'due_date' => today()->subDay()->toDateString(),
        'notes' => 'Call receiver for signed POD.',
        'resolved' => false,
    ], ['company' => $this->company->id])->assertOk();

    $workspace = $this->getJson('api/v1/lr-dispatch/workspace', ['company' => $this->company->id]);
    $card = collect($workspace->json('data.columns'))->flatMap(fn (array $column): array => $column['cards'])->firstWhere('id', $lr['id']);
    expect($card['flags'])->toContain('follow_up_overdue')
        ->and($card['follow_up']['notes'])->toBe('Call receiver for signed POD.');

    $detail = $this->getJson("api/v1/lr-dispatch/lrs/{$lr['id']}", ['company' => $this->company->id]);
    $detail->assertOk()->assertJsonPath('data.follow_up.assigned_to', $this->user->id);
    expect($detail->json('data.timeline'))->not->toBeEmpty()
        ->and($detail->json('data.assignees.0.id'))->toBe($this->user->id);

    $this->putJson("api/v1/lr-dispatch/lrs/{$lr['id']}/follow-up", [
        'assigned_to' => $this->user->id, 'resolved' => true,
    ], ['company' => $this->company->id])->assertOk();
    $workspace = $this->getJson('api/v1/lr-dispatch/workspace', ['company' => $this->company->id]);
    expect(collect($workspace->json('data.columns'))->flatMap(fn (array $column): array => $column['cards'])->firstWhere('id', $lr['id'])['flags'])->not->toContain('follow_up_overdue');
    expect(AuditEvent::query()->where('subject_id', $lr['id'])->whereIn('action', ['follow_up_assigned', 'follow_up_updated'])->count())->toBe(2);
});

test('follow up assignment notifies only a newly assigned company member', function (): void {
    $lr = workspaceLr('WS-FOLLOW-NOTIFY', '2026-11-10');
    $first = User::factory()->create();
    $second = User::factory()->create();
    $first->companies()->attach($this->company->id);
    $second->companies()->attach($this->company->id);
    Notification::fake();

    $payload = ['assigned_to' => $first->id, 'due_date' => '2026-11-20', 'notes' => 'Call the consignee.', 'resolved' => false];
    $this->putJson("api/v1/lr-dispatch/lrs/{$lr['id']}/follow-up", $payload, ['company' => $this->company->id])->assertOk();

    Notification::assertSentTo($first, AppNotification::class, function (AppNotification $notice) use ($lr): bool {
        return $notice->message->type === 'lr_follow_up_assigned'
            && $notice->channels === ['database', 'mail']
            && $notice->message->params['number'] === $lr['number']
            && $notice->message->params['route'] === 'HUBLI → PUNE'
            && $notice->message->url === "/admin/modules/lr-receipts/dispatch-board/{$lr['id']}/related-documents";
    });
    Notification::assertNotSentTo([$second, $this->user], AppNotification::class);

    $this->putJson("api/v1/lr-dispatch/lrs/{$lr['id']}/follow-up", [...$payload, 'notes' => 'Updated notes only.'], ['company' => $this->company->id])->assertOk();
    Notification::assertSentToTimes($first, AppNotification::class, 1);

    $this->putJson("api/v1/lr-dispatch/lrs/{$lr['id']}/follow-up", [...$payload, 'assigned_to' => $second->id], ['company' => $this->company->id])->assertOk();
    Notification::assertSentToTimes($second, AppNotification::class, 1);
    Notification::assertSentToTimes($first, AppNotification::class, 1);

    $this->putJson("api/v1/lr-dispatch/lrs/{$lr['id']}/follow-up", [...$payload, 'assigned_to' => null], ['company' => $this->company->id])->assertOk();
    $this->putJson("api/v1/lr-dispatch/lrs/{$lr['id']}/follow-up", [...$payload, 'assigned_to' => $this->user->id], ['company' => $this->company->id])->assertOk();
    Notification::assertNotSentTo($this->user, AppNotification::class);
    Notification::assertSentToTimes($second, AppNotification::class, 1);
});

test('fixed dispatch timing drives attention and the daily digest notifies staff', function (): void {
    $lr = workspaceLr('WS-SLA-001', '2026-11-10');
    LrDispatchEntry::query()->where('invoice_id', $lr['id'])->update(['stage_changed_at' => now()->subDays(4)]);
    $workspace = $this->getJson('api/v1/lr-dispatch/workspace', ['company' => $this->company->id]);
    $workspace->assertJsonPath('data.summary.attention_sla_days', 3)
        ->assertJsonPath('data.summary.settled_window_days', 30)
        ->assertJsonMissingPath('data.capabilities.manage_settings');
    expect(collect($workspace->json('data.columns'))->flatMap(fn (array $column): array => $column['cards'])->firstWhere('id', $lr['id'])['flags'])->toContain('no_lorry');

    $this->putJson('api/v1/lr-dispatch/settings', [
        'attention_sla_days' => 7,
        'settled_window_days' => 45,
    ], ['company' => $this->company->id])->assertNotFound();

    Notification::fake();
    Artisan::call('lr-receipts:dispatch-digest', ['company' => $this->company->id]);
    Notification::assertSentTo($this->user, AppNotification::class);
});

test('workspace cards fall back between invoice and consignment item routes', function (): void {
    $lr = workspaceLr('WS-ROUTE-001', '2026-12-14');
    $model = Invoice::query()->findOrFail($lr['id']);
    $model->update(['tr_from_name' => 'TUMB', 'tr_to_name' => 'BOKARO']);
    $model->items()->update(['tr_from_name' => null, 'tr_to_name' => null]);

    $card = fn (): array => collect($this->getJson('api/v1/lr-dispatch/workspace', ['company' => $this->company->id])->json('data.columns'))
        ->flatMap(fn (array $column): array => $column['cards'])->firstWhere('id', $lr['id']);

    expect($card()['from'])->toBe('TUMB')->and($card()['to'])->toBe('BOKARO');

    $model->update(['tr_from_name' => null, 'tr_to_name' => null]);
    $model->items()->update(['tr_from_name' => 'HUBLI', 'tr_to_name' => 'PUNE']);

    expect($card()['from'])->toBe('HUBLI')->and($card()['to'])->toBe('PUNE');
});

test('workspace display dates follow company preferences while raw dates still drive filters', function (): void {
    $lr = workspaceLr('WS-DATE-PREF', '2026-12-04 13:45:00');
    $this->postJson('api/v1/invoices', Invoice::factory()->raw([
        'type' => Invoice::TYPE_LORRY_RECEIPT,
        'template_name' => 'lorry_receipt',
        'invoice_number' => 'WS-DATE-PREF-TRIP',
        'invoice_date' => '2026-12-05 14:30:00',
        'tr_received_no_bilties' => 'WS-DATE-PREF',
        'items' => [],
    ]), ['company' => $this->company->id])->assertOk();
    $this->putJson("api/v1/lr-dispatch/lrs/{$lr['id']}/follow-up", [
        'due_date' => '2026-12-06',
    ], ['company' => $this->company->id])->assertOk();
    CompanySetting::setSettings([
        'carbon_date_format' => 'd/m/Y',
        'carbon_time_format' => 'H:i',
        'invoice_use_time' => 'NO',
    ], $this->company->id);

    $loadWorkspace = function (): array {
        $response = $this->getJson('api/v1/lr-dispatch/workspace?date_from=2026-12-01&date_to=2026-12-31', ['company' => $this->company->id]);
        $response->assertOk()->assertJsonPath('data.summary.total_lrs', 1);

        return $response->json('data');
    };
    $workspace = $loadWorkspace();
    $card = collect($workspace['columns'])->flatMap(fn (array $column): array => $column['cards'])->firstWhere('id', $lr['id']);
    expect($card['date'])->toStartWith('2026-12-04')
        ->and($card['formatted_date'])->toBe('04/12/2026')
        ->and($card['follow_up']['formatted_due_date'])->toBe('06/12/2026')
        ->and($workspace['trips'][0]['formatted_date'])->toBe('05/12/2026')
        ->and($workspace['period'])->toBe(['from' => '01/12/2026', 'to' => '31/12/2026']);

    CompanySetting::setSettings(['invoice_use_time' => 'YES'], $this->company->id);
    $workspace = $loadWorkspace();
    $card = collect($workspace['columns'])->flatMap(fn (array $column): array => $column['cards'])->firstWhere('id', $lr['id']);
    expect($card['formatted_date'])->toBe('04/12/2026 13:45')
        ->and($card['follow_up']['formatted_due_date'])->toBe('06/12/2026 00:00')
        ->and($workspace['trips'][0]['formatted_date'])->toBe('05/12/2026 14:30')
        ->and($workspace['period'])->toBe(['from' => '01/12/2026 00:00', 'to' => '31/12/2026 00:00']);
});

test('workspace date range limits cards and aggregate kpis', function (): void {
    $november = workspaceLr('WS-DATE-NOV', '2026-11-15');
    $december = workspaceLr('WS-DATE-DEC', '2026-12-15');

    $response = $this->getJson('api/v1/lr-dispatch/workspace?date_from=2026-12-01&date_to=2026-12-31', ['company' => $this->company->id]);
    $response->assertOk()->assertJsonPath('data.summary.total_lrs', 1);
    expect(collect($response->json('data.columns'))->flatMap(fn (array $column): array => $column['cards'])->pluck('id')->all())
        ->toBe([$december['id']])
        ->and($response->json('data.summary.total_lrs'))->toBe(1)
        ->and(collect($response->json('data.columns'))->flatMap(fn (array $column): array => $column['cards'])->pluck('id')->all())
        ->not->toContain($november['id']);

    $this->getJson('api/v1/lr-dispatch/workspace?date_from=2026-12-31&date_to=2026-12-01', ['company' => $this->company->id])
        ->assertUnprocessable();
});

test('dispatch abilities enforce operational and management access independently', function (): void {
    $lr = workspaceLr('WS-ROLE-001', '2026-11-10');
    $mediaId = $this->post("api/v1/invoices/{$lr['id']}/pod", ['file' => UploadedFile::fake()->image('role-pod.jpg')], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
    $receipt = Invoice::factory()->create(['company_id' => $this->company->id, 'type' => Invoice::TYPE_INVOICE_RECEIPT, 'total' => 50000, 'due_amount' => 50000]);
    InvoiceItem::factory()->create(['invoice_id' => $receipt->id, 'company_id' => $this->company->id, 'source_lr_invoice_id' => $lr['id'], 'total' => 50000]);
    $limited = User::factory()->create(['role' => 'user']);
    $limited->companies()->attach($this->company->id);
    $boardAbility = Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD);
    $manageAbility = Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_DISPATCH);
    BouncerFacade::scope()->to($this->company->id);
    BouncerFacade::allow($limited)->to($boardAbility, null);
    BouncerFacade::refresh();
    Sanctum::actingAs($limited, ['*']);

    $response = $this->getJson('api/v1/lr-dispatch/workspace', ['company' => $this->company->id]);
    $response->assertOk()
        ->assertJsonPath('data.capabilities.manage_dispatch', false)
        ->assertJsonMissingPath('data.finance')
        ->assertJsonMissingPath('data.lanes')
        ->assertJsonMissingPath('data.summary.customer_due');
    $card = collect($response->json('data.columns'))->flatMap(fn (array $column): array => $column['cards'])->firstWhere('id', $lr['id']);
    expect($card)->not->toHaveKey('customer_due')
        ->and($card)->not->toHaveKey('recognized_revenue')
        ->and($card['links'])->not->toHaveKey('customer_payment');

    $detail = $this->getJson("api/v1/lr-dispatch/lrs/{$lr['id']}", ['company' => $this->company->id]);
    $detail->assertOk()->assertJsonPath('data.assignees', [])
        ->assertJsonMissingPath('data.card.customer_due')
        ->assertJsonMissingPath('data.chain');
    $this->get("api/v1/invoices/{$lr['id']}/pod/{$mediaId}", ['company' => $this->company->id])->assertOk();
    $this->getJson("api/v1/invoices/{$lr['id']}/related-documents", ['company' => $this->company->id])
        ->assertOk()
        ->assertJsonPath('data.capabilities.view_documents', false)
        ->assertJsonPath('data.capabilities.manage_dispatch', false)
        ->assertJsonMissingPath('data.lr.total')
        ->assertJsonMissingPath('data.invoice_receipts.0.total')
        ->assertJsonMissingPath('data.invoice_receipts.0.due_amount')
        ->assertJsonMissingPath('data.invoice_receipts.0.consignment')
        ->assertJsonMissingPath('data.lorry_receipts.0.trip_analysis');
    $this->putJson("api/v1/lr-dispatch/lrs/{$lr['id']}/follow-up", ['notes' => 'Not allowed'], ['company' => $this->company->id])->assertForbidden();

    BouncerFacade::allow($limited)->to($manageAbility, null);
    BouncerFacade::refresh();
    $this->putJson("api/v1/lr-dispatch/lrs/{$lr['id']}/follow-up", ['notes' => 'Allowed now'], ['company' => $this->company->id])
        ->assertOk()->assertJsonPath('data.notes', 'Allowed now');
});
