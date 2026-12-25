<?php

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Money\Models\Currency;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Platform\Audit\Application\AuditRecorder;
use App\Platform\Audit\Application\AuditSnapshot;
use App\Platform\Audit\Models\AuditEvent;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Silber\Bouncer\BouncerFacade;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
    $this->owner = User::query()->findOrFail(1);
    $this->companyId = (int) $this->owner->companies()->first()->id;
    $this->withHeaders(['company' => $this->companyId]);
    Sanctum::actingAs($this->owner, ['*']);
    $this->usd = (int) Currency::query()->where('code', 'USD')->value('id');
    CompanySetting::setSettings(['currency' => $this->usd], $this->companyId);
    $this->customer = Customer::factory()->create([
        'company_id' => $this->companyId, 'currency_id' => $this->usd,
    ]);
});

function auditInvoicePayload($test): array
{
    return Invoice::factory()->raw([
        'company_id' => $test->companyId,
        'customer_id' => $test->customer->id,
        'currency_id' => $test->usd,
        'items' => [InvoiceItem::factory()->raw()],
        'taxes' => [],
    ]);
}

function auditMember(int $companyId, ?string $role = null): User
{
    $member = User::factory()->create(['role' => 'user']);
    $member->companies()->attach($companyId);
    if ($role !== null) {
        BouncerFacade::scope()->onceTo($companyId, fn () => $member->assign($role));
        BouncerFacade::refresh();
    }

    return $member;
}

test('invoice writes record actor source and actual field changes but no-op saves stay silent', function () {
    $payload = auditInvoicePayload($this);
    $invoiceId = (int) $this->postJson('api/v1/invoices', $payload)->assertOk()->json('data.id');
    $created = AuditEvent::query()->where('subject_id', $invoiceId)->sole();
    expect($created->action)->toBe('created')
        ->and($created->company_id)->toBe($this->companyId)
        ->and($created->actor_id)->toBe($this->owner->id)
        ->and($created->source)->toBe('api.v1');

    $payload['notes'] = 'An internal note is audit activity';
    $this->putJson("api/v1/invoices/{$invoiceId}", $payload)->assertOk();
    $this->putJson("api/v1/invoices/{$invoiceId}", $payload)->assertOk();

    expect(AuditEvent::query()->where('subject_id', $invoiceId)->count())->toBe(2);
    $updated = AuditEvent::query()->where('subject_id', $invoiceId)->latest('id')->firstOrFail();
    $note = collect($updated->changes)->firstWhere('field', 'notes');
    expect($updated->action)->toBe('updated')
        ->and($note['from'])->not->toBe('An internal note is audit activity')
        ->and($note['to'])->toBe('An internal note is audit activity');

    $this->getJson("api/v1/invoices/{$invoiceId}/audit-events?per_page=1")
        ->assertOk()->assertJsonPath('data.0.id', $updated->id)
        ->assertJsonPath('next_cursor', (string) $updated->id)
        ->assertJsonCount(1, 'data');
    $this->getJson("api/v1/invoices/{$invoiceId}/audit-events?per_page=1&cursor={$updated->id}")
        ->assertOk()->assertJsonPath('data.0.id', $created->id)
        ->assertJsonPath('next_cursor', null);
});

test('payment notes and financial corrections retain old and new values', function () {
    $payment = Payment::factory()->create([
        'company_id' => $this->companyId, 'customer_id' => $this->customer->id,
        'currency_id' => $this->usd, 'amount' => 10000, 'base_amount' => 10000, 'exchange_rate' => 1,
    ]);
    $payload = Payment::factory()->raw([
        'payment_number' => $payment->payment_number, 'payment_date' => (string) $payment->payment_date,
        'customer_id' => $this->customer->id, 'currency_id' => $this->usd,
        'amount' => 10000, 'exchange_rate' => 1, 'notes' => 'Before',
    ]);
    $this->putJson("api/v1/payments/{$payment->id}", $payload)->assertOk();
    $payload['notes'] = 'After';
    $payload['amount'] = 9000;
    $this->putJson("api/v1/payments/{$payment->id}", $payload)->assertOk();

    $changes = AuditEvent::query()->where('subject_type', 'customer_payment')
        ->where('subject_id', $payment->id)->latest('id')->firstOrFail()->changes;
    expect(collect($changes)->firstWhere('field', 'notes')['from'])->toBe('Before')
        ->and(collect($changes)->firstWhere('field', 'notes')['to'])->toBe('After')
        ->and(collect($changes)->firstWhere('field', 'amount')['from'])->toBe(10000)
        ->and(collect($changes)->firstWhere('field', 'amount')['to'])->toBe(9000);
});

test('timeline access follows record permissions and tenant scope', function () {
    $invoice = Invoice::factory()->create(['company_id' => $this->companyId, 'customer_id' => $this->customer->id]);
    app(AuditRecorder::class)->action($invoice, 'updated');
    $denied = auditMember($this->companyId);
    Sanctum::actingAs($denied, ['*']);
    $this->getJson("api/v1/invoices/{$invoice->id}/audit-events")->assertForbidden();

    $reader = auditMember($this->companyId, 'preset:read-only');
    Sanctum::actingAs($reader, ['*']);
    $this->getJson("api/v1/invoices/{$invoice->id}/audit-events")->assertOk()
        ->assertJsonPath('data.0.actor.id', $this->owner->id);

    Sanctum::actingAs($this->owner, ['*']);
    $otherCompany = Company::factory()->create();
    $this->owner->companies()->attach($otherCompany->id);
    $this->withHeaders(['company' => $otherCompany->id]);
    $this->getJson("api/v1/invoices/{$invoice->id}/audit-events")->assertNotFound();
});

test('audit inserts roll back with their business transaction', function () {
    $invoice = Invoice::factory()->create(['company_id' => $this->companyId, 'customer_id' => $this->customer->id]);

    try {
        DB::transaction(function () use ($invoice): void {
            app(AuditRecorder::class)->action($invoice, 'updated');
            throw new RuntimeException('Force rollback');
        });
    } catch (RuntimeException) {
        // Expected: the audit write and business write share one transaction.
    }

    expect(AuditEvent::query()->count())->toBe(0);
});

test('audit events cannot be edited or deleted through the model', function () {
    $invoice = Invoice::factory()->create(['company_id' => $this->companyId, 'customer_id' => $this->customer->id]);
    $event = app(AuditRecorder::class)->action($invoice, 'updated');
    expect(fn () => $event->update(['action' => 'created']))->toThrow(LogicException::class)
        ->and(fn () => $event->delete())->toThrow(LogicException::class);
});

test('legacy backfill is honest and idempotent', function () {
    $invoice = Invoice::factory()->create(['company_id' => $this->companyId, 'customer_id' => $this->customer->id]);
    Artisan::call('audit:backfill-documents', ['--skip-dispatch' => true]);
    $event = AuditEvent::query()->where('subject_id', $invoice->id)->where('action', 'legacy_snapshot')->sole();
    expect($event->source)->toBe('legacy.backfill')
        ->and($event->metadata['record_updated_at'])->not->toBeNull();
    $count = AuditEvent::query()->count();
    Artisan::call('audit:backfill-documents', ['--skip-dispatch' => true]);
    expect(AuditEvent::query()->count())->toBe($count);
});

test('snapshots omit hashes secrets and regenerated internal relation ids', function () {
    $invoice = Invoice::factory()->create([
        'company_id' => $this->companyId,
        'customer_id' => $this->customer->id,
        'unique_hash' => 'public-download-hash',
    ]);
    $invoice->setAttribute('access_token', 'must-not-be-recorded');
    $snapshot = app(AuditSnapshot::class)->invoice($invoice);

    expect($snapshot['attributes'])->not->toHaveKeys(['id', 'company_id', 'unique_hash', 'access_token'])
        ->and(json_encode($snapshot))->not->toContain('public-download-hash', 'must-not-be-recorded');
});
