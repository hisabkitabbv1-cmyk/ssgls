<?php

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Money\Models\Currency;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Events\InvoiceCreated;
use App\Domains\Sales\Events\InvoicePaid;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Platform\Modules\Application\ModuleAbilitySync;
use App\Platform\Notifications\Application\NotificationPreferences;
use App\Platform\Notifications\AppNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Silber\Bouncer\BouncerFacade;

use function Tests\enableLrReceiptsModule;
use function Tests\migrateLrReceiptsSchema;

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
        'company_id' => $this->companyId,
        'currency_id' => $this->usd,
        'name' => 'Globex',
    ]);
});

function documentActivityMember(int $companyId, ?string $role = null): User
{
    $member = User::factory()->create(['role' => 'user']);
    $member->companies()->attach($companyId);

    if ($role !== null) {
        BouncerFacade::scope()->onceTo($companyId, fn () => $member->assign($role));
        BouncerFacade::refresh();
    }

    return $member;
}

function documentActivityPayload($test, string $type = Invoice::TYPE_INVOICE): array
{
    return Invoice::factory()->raw([
        'company_id' => $test->companyId,
        'customer_id' => $test->customer->id,
        'currency_id' => $test->usd,
        'type' => $type,
        'template_name' => match ($type) {
            Invoice::TYPE_INVOICE_RECEIPT => 'invoice_receipt',
            Invoice::TYPE_LR_RECEIPT => 'lr_receipt',
            Invoice::TYPE_LORRY_RECEIPT => 'lorry_receipt',
            default => 'invoice1',
        },
        'items' => [InvoiceItem::factory()->raw(
            in_array($type, [Invoice::TYPE_LR_RECEIPT, Invoice::TYPE_INVOICE_RECEIPT], true)
                ? ['tr_consignment_number' => 'CN-ACTIVITY-1']
                : []
        )],
        'taxes' => [],
    ]);
}

function documentActivityNotices(User $user, string $type): Collection
{
    return Notification::sent($user, AppNotification::class)
        ->filter(fn (AppNotification $notice): bool => $notice->message->type === $type)
        ->values();
}

test('creating each document kind tells viewers, not the actor or members without access', function (string $type, string $section, string $label) {
    Notification::fake();
    $reader = documentActivityMember($this->companyId, 'preset:read-only');
    $bystander = documentActivityMember($this->companyId);

    if ($type !== Invoice::TYPE_INVOICE) {
        migrateLrReceiptsSchema();
        enableLrReceiptsModule();
        $abilities = app(ModuleAbilitySync::class);
        $abilities->grant('lr-receipts', $abilities->entriesFor('LrReceipts', 'lr-receipts'));
    }

    if ($type === Invoice::TYPE_INVOICE_RECEIPT) {
        $lrPayload = documentActivityPayload($this, Invoice::TYPE_LR_RECEIPT);
        $lrPayload['invoice_number'] = 'CN-ACTIVITY-1';
        $lrPayload['items'][0]['name'] = 'CN-ACTIVITY-1';
        $this->postJson('api/v1/invoices', $lrPayload)->assertOk();
    }

    $response = $this->postJson('api/v1/invoices', documentActivityPayload($this, $type))->assertOk();
    $invoiceId = (int) $response->json('data.id');

    Notification::assertSentTo($reader, AppNotification::class, fn (AppNotification $notice): bool => $notice->message->type === 'document_created'
        && $notice->message->url === "/admin/{$section}/{$invoiceId}/view"
        && $notice->message->params['document'] === "inbox.documents.{$label}"
        && $notice->message->params['member'] === $this->owner->name);
    Notification::assertNotSentTo([$this->owner, $bystander], AppNotification::class, fn (AppNotification $notice): bool => $notice->message->type === 'document_created');
})->with([
    'invoice' => [Invoice::TYPE_INVOICE, 'invoices', 'invoice'],
    'invoice receipt' => [Invoice::TYPE_INVOICE_RECEIPT, 'invoice-receipts', 'invoice_receipt'],
    'LR receipt' => [Invoice::TYPE_LR_RECEIPT, 'lr-receipts', 'lr_receipt'],
    'lorry receipt' => [Invoice::TYPE_LORRY_RECEIPT, 'lorry-receipts', 'lorry_receipt'],
]);

test('notes-only and repeated invoice saves stay silent while a material edit notifies once', function () {
    Notification::fake();
    $colleague = documentActivityMember($this->companyId, 'owner');
    $payload = documentActivityPayload($this);
    $invoiceId = (int) $this->postJson('api/v1/invoices', $payload)->assertOk()->json('data.id');

    $payload['notes'] = 'An internal note only';
    $this->putJson("api/v1/invoices/{$invoiceId}", $payload)->assertOk();
    expect(documentActivityNotices($colleague, 'document_changed'))->toHaveCount(0);

    $payload['items'][0]['price'] += 500;
    $this->putJson("api/v1/invoices/{$invoiceId}", $payload)->assertOk();
    $this->putJson("api/v1/invoices/{$invoiceId}", $payload)->assertOk();

    expect(documentActivityNotices($colleague, 'document_changed'))->toHaveCount(1);
    Notification::assertNotSentTo($this->owner, AppNotification::class, fn (AppNotification $notice): bool => $notice->message->type === 'document_changed');
});

test('notes-only payment saves stay silent while a financial correction tells other payment viewers', function () {
    Notification::fake();
    $colleague = documentActivityMember($this->companyId, 'owner');
    $payment = Payment::factory()->create([
        'company_id' => $this->companyId,
        'customer_id' => $this->customer->id,
        'currency_id' => $this->usd,
        'amount' => 10000,
        'base_amount' => 10000,
        'exchange_rate' => 1,
    ]);
    $payload = Payment::factory()->raw([
        'payment_number' => $payment->payment_number,
        'payment_date' => (string) $payment->payment_date,
        'customer_id' => $this->customer->id,
        'currency_id' => $this->usd,
        'amount' => 10000,
        'exchange_rate' => 1,
        'notes' => 'Notes only',
    ]);

    $this->putJson("api/v1/payments/{$payment->id}", $payload)->assertOk();
    expect(documentActivityNotices($colleague, 'payment_changed'))->toHaveCount(0);

    $payload['amount'] = 9000;
    $this->putJson("api/v1/payments/{$payment->id}", $payload)->assertOk();
    $this->putJson("api/v1/payments/{$payment->id}", $payload)->assertOk();

    expect(documentActivityNotices($colleague, 'payment_changed'))->toHaveCount(1)
        ->and(documentActivityNotices($colleague, 'payment_changed')->first()->message->url)->toBe("/admin/payments/{$payment->id}/view");
    Notification::assertNotSentTo($this->owner, AppNotification::class, fn (AppNotification $notice): bool => $notice->message->type === 'payment_changed');
});

test('a non-payment paid transition uses the receipt link and excludes its actor', function () {
    Notification::fake();
    $reader = documentActivityMember($this->companyId, 'preset:read-only');
    $invoice = Invoice::factory()->create([
        'company_id' => $this->companyId,
        'customer_id' => $this->customer->id,
        'type' => Invoice::TYPE_INVOICE_RECEIPT,
        'paid_status' => Invoice::STATUS_PAID,
    ]);

    InvoicePaid::dispatch((int) $invoice->id, $this->companyId, (int) $this->owner->id);
    InvoicePaid::dispatch((int) $invoice->id, $this->companyId, (int) $this->owner->id, 123);

    expect(documentActivityNotices($reader, 'invoice_paid'))->toHaveCount(1)
        ->and(documentActivityNotices($reader, 'invoice_paid')->first()->message->url)->toBe("/admin/invoice-receipts/{$invoice->id}/view");
    Notification::assertNotSentTo($this->owner, AppNotification::class, fn (AppNotification $notice): bool => $notice->message->type === 'invoice_paid');
});

test('a personal opt-out applies to document activity', function () {
    Notification::fake();
    $reader = documentActivityMember($this->companyId, 'preset:read-only');
    app(NotificationPreferences::class)->update($reader, ['document_created' => ['bell' => false]]);
    $invoice = Invoice::factory()->create([
        'company_id' => $this->companyId,
        'customer_id' => $this->customer->id,
    ]);

    InvoiceCreated::dispatch((int) $invoice->id, $this->companyId, (int) $this->owner->id);

    Notification::assertNotSentTo($reader, AppNotification::class);
});

test('the standalone allocation editor notifies once and repeated identical allocations stay silent', function () {
    Notification::fake();
    $colleague = documentActivityMember($this->companyId, 'owner');
    $invoice = Invoice::factory()->create([
        'company_id' => $this->companyId,
        'customer_id' => $this->customer->id,
        'currency_id' => $this->usd,
        'status' => Invoice::STATUS_SENT,
        'paid_status' => Invoice::STATUS_UNPAID,
        'total' => 10000,
        'due_amount' => 10000,
        'base_total' => 10000,
        'base_due_amount' => 10000,
        'exchange_rate' => 1,
    ]);
    $payment = Payment::factory()->create([
        'company_id' => $this->companyId,
        'customer_id' => $this->customer->id,
        'currency_id' => $this->usd,
        'amount' => 10000,
        'base_amount' => 10000,
        'exchange_rate' => 1,
    ]);
    $payload = ['allocations' => [['invoice_id' => $invoice->id, 'amount' => 10000]]];

    $this->putJson("api/v1/payments/{$payment->id}/allocations", $payload)->assertOk();
    $this->putJson("api/v1/payments/{$payment->id}/allocations", $payload)->assertOk();

    expect(documentActivityNotices($colleague, 'payment_changed'))->toHaveCount(1);
    Notification::assertNotSentTo($this->owner, AppNotification::class, fn (AppNotification $notice): bool => $notice->message->type === 'payment_changed');
});
