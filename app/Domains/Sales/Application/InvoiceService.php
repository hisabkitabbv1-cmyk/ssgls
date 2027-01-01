<?php

namespace App\Domains\Sales\Application;

use App;
use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Metadata\Contracts\CustomFieldValueWriter;
use App\Domains\Metadata\Models\CustomField;
use App\Domains\Purchases\Application\ChallanSettlementService;
use App\Domains\Sales\Contracts\DocumentExchangeRateRecorder;
use App\Domains\Sales\Contracts\InvoiceEmailSender;
use App\Domains\Sales\Contracts\InvoicePdfAttachments;
use App\Domains\Sales\Contracts\InvoicePdfDataProvider;
use App\Domains\Sales\Events\InvoiceChanged;
use App\Domains\Sales\Events\InvoiceCreated;
use App\Domains\Sales\Mail\SendInvoiceMail;
use App\Domains\Sales\Models\Estimate;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Audit\Application\AuditRecorder;
use App\Platform\Audit\Application\AuditSnapshot;
// HisabKitab feature — LR link services live in the LrReceipts module.
use App\Platform\Mail\Contracts\MailConfigurator;
use App\Platform\Pdf\Application\PdfFilenameService;
use App\Platform\Pdf\Facades\Pdf;
use App\Platform\Pdf\Rendering\PdfMetadata;
use App\Platform\Pdf\Rendering\PdfTemplateUtils;
use App\Platform\Pdf\Rendering\QrCode;
use App\Support\Modules\ModuleSwitch;
use App\Support\MoneyConversion;
use App\Support\PublicToken;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;
use Modules\LrReceipts\Application\LrLinkService;
use Modules\LrReceipts\Listeners\SynchronizeDispatchRecords;
use Modules\LrReceipts\Models\Trip as LrTrip;
use Throwable;

class InvoiceService implements InvoicePdfDataProvider
{
    /**
     * Relations a single-document payload is always returned with.
     */
    private const DETAIL_RELATIONS = ['items', 'items.fields', 'items.fields.customField', 'customer', 'taxes', 'creditNotes'];

    /**
     * Changes worth telling another member about. Notes, custom fields and
     * internal bookkeeping deliberately stay out of the bell.
     */
    private const MATERIAL_FIELDS = [
        'customer_id', 'currency_id', 'sub_total', 'tax', 'discount_val', 'total',
        'status', 'paid_status', 'tr_consignor', 'tr_consignee', 'tr_from_name',
        'tr_to_name', 'tr_vehicle_number', 'tr_received_no_bilties', 'tr_delivery_at',
    ];

    public function __construct(
        private readonly DocumentItemService $documentItemService,
        private readonly CreditNoteService $creditNoteService,
        private readonly MailConfigurator $mailConfigurator,
        private readonly CustomFieldValueWriter $customFieldValueWriter,
        private readonly DocumentExchangeRateRecorder $exchangeRateRecorder,
        private readonly InvoiceEmailSender $invoiceEmailSender,
        private readonly InvoicePdfAttachments $pdfAttachments,
        private readonly InvoicePaymentLinks $paymentLinks,
        private readonly ChallanSettlementService $challanSettlements,
        private readonly LrLinkService $lrLinks,
        private readonly SynchronizeDispatchRecords $dispatchRecords,
        private readonly PdfFilenameService $pdfFilenames,
        private readonly AuditRecorder $audit,
        private readonly AuditSnapshot $auditSnapshots,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>|null  $taxes
     */
    public function create(
        array $attributes,
        array $items,
        ?array $taxes = null,
        ?iterable $customFields = null,
    ): Invoice {
        // Hisabkitab feature — LR links are checked before anything is written;
        // the controller runs this save inside one transaction.
        $lorryLrs = null;
        $type = $attributes['type'] ?? Invoice::TYPE_INVOICE;
        $lrTripId = (int) ($attributes['lr_trip_id'] ?? 0);
        $lrTrip = null;
        unset($attributes['lr_trip_id']);
        // HisabKitab feature — every receipt behavior below runs only while
        // the LrReceipts module is on; with it off, the save takes the vanilla
        // upstream path and a receipt behaves like any other document.
        $receipts = ModuleSwitch::lrReceipts();

        // HisabKitab feature — with the module off, no receipt kind can be
        // minted: a stale payload's receipt type falls back to a plain invoice.
        if (! $receipts && in_array($type, Invoice::RECEIPT_TYPES, true)) {
            $type = Invoice::TYPE_INVOICE;
            $attributes['type'] = $type;
        }

        // Hisabkitabb v1 — every LR receipt requires a proof of delivery.
        if ($receipts && $type === Invoice::TYPE_LR_RECEIPT) {
            $attributes['tr_pod_required'] = true;
            $attributes['tr_docket_charge'] = empty($attributes['tr_docket_charge'])
                ? 10000
                : $attributes['tr_docket_charge'];

            // HisabKitab feature — an LR receipt is not a receivable: it owes
            // nothing on the sales side (the lorry hire sits on the purchases
            // side), and it is not marked paid merely because its due is zero.
            $attributes['due_amount'] = 0;
            $attributes['base_due_amount'] = 0;
        }

        if ($receipts && $type === Invoice::TYPE_INVOICE_RECEIPT) {
            $items = $this->lrLinks->prepareInvoiceReceiptItems((int) $attributes['company_id'], null, $items, (int) $attributes['customer_id']);
        }

        if ($receipts && $type === Invoice::TYPE_LORRY_RECEIPT) {
            if ($lrTripId > 0) {
                $lrTrip = LrTrip::query()->forCompany((int) $attributes['company_id'])->findOrFail($lrTripId);
                $lorryLrs = $this->lrLinks->resolveTripLorryLrs($lrTrip, (string) ($attributes['tr_received_no_bilties'] ?? ''));
            } else {
                $lorryLrs = $this->lrLinks->resolveLorryLrs((int) $attributes['company_id'], (string) ($attributes['tr_received_no_bilties'] ?? ''));
            }
            $attributes['tr_received_no_bilties'] = $lorryLrs === [] ? null : $this->lrLinks->numberList($lorryLrs);
        }

        $invoice = Invoice::create($attributes);

        if ($lorryLrs !== null) {
            $this->lrLinks->syncLorryLinks($invoice, $lorryLrs);
        }
        if ($lrTrip !== null) {
            $this->lrLinks->attachToTrip($lrTrip, $invoice);
        }

        $serial = (new SerialNumberService)
            ->setCompany($invoice->company_id)
            ->setCustomer($invoice->customer_id)
            ->setModel($invoice);
        $serial = $this->applyDocumentTypeNumbering($serial, $invoice->type)
            ->setNextNumbers();

        // Both sequences fall out of the same resolution pass. The visible
        // number itself is rendered client-side and arrived with the payload.
        $invoice->fill([
            'sequence_number' => $serial->nextSequenceNumber,
            'customer_sequence_number' => $serial->nextCustomerSequenceNumber,
        ]);
        $invoice->unique_hash = PublicToken::make();
        $invoice->save();

        $this->documentItemService->createItems($invoice, $items);

        $companyCurrency = CompanySetting::getSetting('currency', $invoice->company_id);

        if ((string) $attributes['currency_id'] !== $companyCurrency) {
            $this->exchangeRateRecorder->record($invoice);
        }

        if ($taxes) {
            $this->documentItemService->createTaxes($invoice, $taxes);
        }

        if ($customFields) {
            $this->customFieldValueWriter->attach($invoice, $customFields);
        }

        // Hisabkitab feature
        $this->syncChallanSettlement($invoice);

        $invoice = Invoice::with(self::DETAIL_RELATIONS)->findOrFail($invoice->id);
        $this->audit->created($invoice, $this->auditSnapshots->invoice($invoice));
        DB::afterCommit(fn () => $this->dispatchRecords->synchronizeInvoiceNow($invoice));
        $actorId = $this->staffActorId();
        DB::afterCommit(fn () => InvoiceCreated::dispatch((int) $invoice->id, (int) $invoice->company_id, $actorId));

        return $invoice;
    }

    /**
     * @throws ValidationException
     */
    public function update(
        Invoice $invoice,
        array $attributes,
        array $items,
        ?array $taxes = null,
        ?iterable $customFields = null,
    ): Invoice {
        $auditBefore = $this->auditSnapshots->invoice($invoice);
        $original = $invoice->getOriginal();

        // Hisabkitab feature — LR links are checked before anything is written.
        $lorryLrs = null;
        unset($attributes['lr_trip_id']);
        // HisabKitab feature — an LR receipt is not a receivable: it stays
        // owing nothing through edits, and its status is left alone (it is
        // not a paid/unpaid sales document). Only while the module is on.
        $lrReceipt = ModuleSwitch::lrReceipts() && $invoice->type === Invoice::TYPE_LR_RECEIPT;

        if ($lrReceipt) {
            $attributes['tr_pod_required'] = (bool) ($attributes['tr_pod_required'] ?? $invoice->tr_pod_required);
            $attributes['tr_docket_charge'] = empty($attributes['tr_docket_charge'])
                ? 10000
                : $attributes['tr_docket_charge'];
            $attributes['due_amount'] = 0;
            $attributes['base_due_amount'] = 0;
        }

        if ($invoice->type === Invoice::TYPE_INVOICE_RECEIPT) {
            $items = $this->lrLinks->prepareInvoiceReceiptItems((int) $invoice->company_id, (int) $invoice->id, $items, (int) ($attributes['customer_id'] ?? $invoice->customer_id));
        }

        if ($invoice->type === Invoice::TYPE_LORRY_RECEIPT) {
            $lrTrip = LrTrip::query()->forCompany((int) $invoice->company_id)->where('lorry_invoice_id', $invoice->id)->first();
            $lorryLrs = $lrTrip !== null
                ? $this->lrLinks->resolveTripLorryLrs($lrTrip, (string) ($attributes['tr_received_no_bilties'] ?? ''))
                : $this->lrLinks->resolveLorryLrs((int) $invoice->company_id, (string) ($attributes['tr_received_no_bilties'] ?? ''), (int) $invoice->id);
            $attributes['tr_received_no_bilties'] = $lorryLrs === [] ? null : $this->lrLinks->numberList($lorryLrs);
        }

        $serial = (new SerialNumberService)
            ->setCompany($invoice->company_id)
            ->setModel($invoice)
            ->setCustomer($attributes['customer_id']);
        $serial = $this->applyDocumentTypeNumbering($serial, $invoice->type)
            ->setModelObject($invoice->id)
            ->setNextNumbers();

        $oldTotal = $invoice->total;

        // HisabKitab feature — an LR receipt never carries sales payments, so
        // its zero due is not "paid amount": the customer may move freely.
        $totalPaidAmount = $lrReceipt ? 0 : ($invoice->total - $invoice->due_amount);

        if ($totalPaidAmount > 0 && (int) $invoice->customer_id !== (int) $attributes['customer_id']) {
            throw ValidationException::withMessages([
                'customer_id' => ['customer_cannot_be_changed_after_payment_is_added'],
            ]);
        }

        if ($attributes['total'] >= 0 && $attributes['total'] < $totalPaidAmount) {
            throw ValidationException::withMessages([
                'total' => ['total_invoice_amount_must_be_more_than_paid_amount'],
            ]);
        }

        if ($oldTotal != $attributes['total']) {
            $oldTotal = (int) round($attributes['total']) - (int) $oldTotal;
        } else {
            $oldTotal = 0;
        }

        if ($lrReceipt) {
            // An LR receipt never owes anything, however the total moves.
            $attributes['due_amount'] = 0;
            $attributes['base_due_amount'] = 0;
        } else {
            $attributes['due_amount'] = ($invoice->due_amount + $oldTotal);
            $attributes['base_due_amount'] = MoneyConversion::toBaseMinor($attributes['due_amount'], $attributes['exchange_rate']);
        }
        $attributes['customer_sequence_number'] = $serial->nextCustomerSequenceNumber;

        $invoice->update($attributes);

        $statusData = $lrReceipt ? [] : $invoice->getInvoiceStatusByAmount($attributes['due_amount']);
        if (! empty($statusData)) {
            $invoice->update($statusData);
        }

        $companyCurrency = CompanySetting::getSetting('currency', $invoice->company_id);

        if ((string) $attributes['currency_id'] !== $companyCurrency) {
            $this->exchangeRateRecorder->record($invoice);
        }

        // Answers to item-level custom fields have no cascade of their own,
        // so they are cleared row by row before the items are replaced.
        foreach ($invoice->items as $lineItem) {
            foreach ($lineItem->fields()->get() as $answer) {
                $answer->delete();
            }
        }

        $previousLrIds = $invoice->type === Invoice::TYPE_INVOICE_RECEIPT
            ? $invoice->items()->whereNotNull('source_lr_invoice_id')->pluck('source_lr_invoice_id')->all()
            : [];

        $invoice->items()->delete();
        $invoice->taxes()->delete();

        if ($lorryLrs !== null) {
            $this->lrLinks->syncLorryLinks($invoice, $lorryLrs);
        }

        $this->documentItemService->createItems($invoice, $items);

        if ($taxes) {
            $this->documentItemService->createTaxes($invoice, $taxes);
        }

        if ($customFields) {
            $this->customFieldValueWriter->update($invoice, $customFields);
        }

        // Hisabkitab feature
        $this->syncChallanSettlement($invoice);

        $changes = $this->materialChanges($invoice, $original, $previousLrIds);
        $invoice = Invoice::with(self::DETAIL_RELATIONS)->findOrFail($invoice->id);
        $this->audit->updated($invoice, $auditBefore, $this->auditSnapshots->invoice($invoice));
        DB::afterCommit(fn () => $this->dispatchRecords->synchronizeInvoiceNow($invoice, $previousLrIds));

        if ($changes !== []) {
            $actorId = $this->staffActorId();
            DB::afterCommit(fn () => InvoiceChanged::dispatch(
                (int) $invoice->id,
                (int) $invoice->company_id,
                $actorId,
                $changes,
            ));
        }

        return $invoice;
    }

    /**
     * @param  array<string, mixed>  $original
     * @param  array<int, mixed>  $previousLrIds
     * @return list<string>
     */
    private function materialChanges(Invoice $invoice, array $original, array $previousLrIds): array
    {
        $changes = [];

        foreach (self::MATERIAL_FIELDS as $field) {
            if ((string) ($original[$field] ?? '') !== (string) ($invoice->getAttribute($field) ?? '')) {
                $changes[] = $field;
            }
        }

        if ($invoice->type === Invoice::TYPE_INVOICE_RECEIPT) {
            $normalise = fn (array $ids): array => collect($ids)->map(fn ($id): int => (int) $id)->unique()->sort()->values()->all();
            $currentLrIds = $invoice->items()->whereNotNull('source_lr_invoice_id')->pluck('source_lr_invoice_id')->all();

            if ($normalise($previousLrIds) !== $normalise($currentLrIds)) {
                $changes[] = 'linked_lrs';
            }
        }

        return $changes;
    }

    private function staffActorId(): ?int
    {
        $actor = Auth::user();

        return $actor instanceof User ? (int) $actor->getKey() : null;
    }

    /**
     * A lorry receipt posts itself to the supplier ledger on save. The sync
     * never fails the receipt: a ledger problem is logged and left to the
     * next save to heal.
     */
    // Hisabkitab feature
    private function syncChallanSettlement(Invoice $invoice): void
    {
        // HisabKitab feature — module-scoped: a challan never settles against
        // a supplier payment while the LrReceipts module is off.
        if (! ModuleSwitch::lrReceipts() || $invoice->type !== Invoice::TYPE_LORRY_RECEIPT) {
            return;
        }

        try {
            $this->challanSettlements->sync(
                $invoice,
                $invoice->creator_id !== null ? (int) $invoice->creator_id : null,
            );
        } catch (Throwable $e) {
            Log::warning('challan_settlement_sync_failed', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function delete(Collection $ids): bool
    {
        // Invoices that lose a credit note in this batch and survive it. Their
        // balances are recomputed once, after every deletion has landed, so a
        // batch deleting several credit notes of the same invoice settles on
        // the right figure instead of one per deleted document.
        $creditedInvoiceIds = [];
        $deletedReceiptLrIds = [];

        // Hisabkitab feature — a deleted lorry receipt releases its LR links.
        $this->lrLinks->forgetLorries(
            Invoice::query()->whereIn('id', $ids)->where('type', Invoice::TYPE_LORRY_RECEIPT)->pluck('id'),
        );

        foreach ($ids as $id) {
            $invoice = Invoice::find($id);

            if ($invoice->allocations()->exists()) {
                throw ValidationException::withMessages([
                    'invoice' => ['invoice_has_payment_allocations'],
                ]);
            }

            $transactions = $invoice->transactions();

            if ($transactions->exists()) {
                $transactions->delete();
            }

            if ($invoice->isCreditNote() && $invoice->related_invoice_id && ! $ids->contains($invoice->related_invoice_id)) {
                $creditedInvoiceIds[$invoice->related_invoice_id] = $invoice->related_invoice_id;
            }

            // Hisabkitab feature
            if ($invoice->type === Invoice::TYPE_LORRY_RECEIPT) {
                $this->challanSettlements->detach($invoice);
            }

            if ($invoice->type === Invoice::TYPE_INVOICE_RECEIPT) {
                $companyId = (int) $invoice->company_id;
                $deletedReceiptLrIds[$companyId] = [
                    ...($deletedReceiptLrIds[$companyId] ?? []),
                    ...$invoice->items()->whereNotNull('source_lr_invoice_id')->pluck('source_lr_invoice_id')->all(),
                ];
            }

            $invoice->reminders()->delete();
            $auditSnapshot = $this->auditSnapshots->invoice($invoice);
            $invoice->delete();
            $this->audit->deleted($invoice, $auditSnapshot);
        }

        // There is no DB-level foreign key on related_invoice_id by convention,
        // so the cascade lives here: nothing that survives the batch may keep
        // pointing at a row that just went away.
        Invoice::whereIn('related_invoice_id', $ids)->update(['related_invoice_id' => null]);

        // Deleting a credit note gives back the amount it had credited off its
        // original invoice (mirror of the create-side adjustment; same symmetry
        // PR #536 implemented). The balance is recomputed from the payments and
        // the credit notes that remain rather than restored from a snapshot, so
        // it is exact whether the invoice was partly paid, partly credited, or
        // both.
        foreach ($creditedInvoiceIds as $creditedInvoiceId) {
            $original = Invoice::find($creditedInvoiceId);

            if ($original) {
                $this->creditNoteService->recalculateBalance($original);
            }
        }

        foreach ($deletedReceiptLrIds as $companyId => $lrIds) {
            DB::afterCommit(fn () => $this->dispatchRecords->synchronizeNow(
                (int) $companyId,
                $lrIds,
                'invoice_receipt.deleted',
            ));
        }

        return true;
    }

    public function sendInvoiceData(Invoice $invoice, array $data): array
    {
        $data['invoice'] = $invoice->toArray();
        $data['customer'] = $invoice->customer->toArray();
        $data['company'] = Company::find($invoice->company_id);
        $data['subject'] = $invoice->getEmailString($data['subject']);
        $data['body'] = $invoice->getEmailString($data['body']);
        $data['attach'] = $this->attachment($invoice, $invoice->getEmailAttachmentSetting());
        $data['payment_link'] = $this->paymentLinks->forInvoice($invoice);

        return $data;
    }

    /**
     * The PDF an email carries, or none, under the company's filename format.
     *
     * @return array{data: mixed, filename: string}
     */
    public function attachment(Invoice $invoice, bool $attach): array
    {
        return [
            'data' => $attach ? $this->getPdfData($invoice) : null,
            'filename' => $this->pdfFilenames->filename($invoice, 'invoice'),
        ];
    }

    public function preview(Invoice $invoice, array $data): array
    {
        $data = $this->sendInvoiceData($invoice, $data);

        return ['type' => 'preview', 'view' => new SendInvoiceMail($data)];
    }

    public function send(Invoice $invoice, array $data): array
    {
        $data = $this->sendInvoiceData($invoice, $data);

        $this->mailConfigurator->applyCompanyConfig($invoice->company_id);

        $previousStatus = $invoice->status;
        $this->invoiceEmailSender->send($data, $invoice->isCreditNote());

        DB::transaction(function () use ($invoice, $previousStatus): void {
            if ($invoice->status == Invoice::STATUS_DRAFT) {
                $invoice->status = Invoice::STATUS_SENT;
                $invoice->sent = true;
                $invoice->save();
            }

            $this->audit->action($invoice, 'sent', $previousStatus !== $invoice->status
                ? [$this->audit->change('status', $previousStatus, $invoice->status)]
                : []);
        });

        return [
            'success' => true,
            'type' => 'send',
        ];
    }

    public function getPdfData(Invoice $invoice): mixed
    {
        $taxes = collect();

        if ($invoice->tax_per_item === 'YES') {
            foreach ($invoice->items as $item) {
                foreach ($item->taxes as $appliedTax) {
                    // Rows of one tax type collapse onto the first row seen for
                    // it, which then carries the running total for the document.
                    // That row is a copy: the original belongs to the loaded
                    // item, and a total written into it would be counted again
                    // on the next render of the same instance.
                    $running = $taxes->first(fn ($seen) => $seen->tax_type_id == $appliedTax->tax_type_id);

                    if ($running) {
                        $running->amount += $appliedTax->amount;
                    } else {
                        $taxes->push(clone $appliedTax);
                    }
                }
            }
        }

        $invoiceTemplate = Invoice::find($invoice->id)->template_name;

        // Cheap either way: relatedInvoice is null for regular invoices and
        // creditNotes is empty for credit notes. Eager-loaded here so the
        // invoice templates can reference the paired document.
        $invoice->loadMissing(['relatedInvoice', 'creditNotes']);

        $company = Company::find($invoice->company_id);
        $language = CompanySetting::getSetting('language', $company->id);
        // Scoped to this document's company: the definitions become column
        // headers on the rendered page, so an unscoped lookup would print one
        // tenant's field labels on another's documents. Not whereCompany(),
        // which reads the request header and so is wrong for a portal
        // download or a queued mail job.
        $customFields = CustomField::query()
            ->where('company_id', $invoice->company_id)
            ->where('model_type', 'Item')
            ->wherePrinted()
            ->get();

        // Document-level definitions the author asked to have printed. They
        // render in the details block beside the number and the dates, which
        // is where a custom date belongs (#237).
        $documentFields = CustomField::query()
            ->where('company_id', $invoice->company_id)
            ->where('model_type', 'Invoice')
            ->wherePrinted()
            ->orderBy('order')
            ->get();

        App::setLocale($language);

        // Absent for a company that never uploaded one; the templates cope.
        $logo = $company->logo_path;

        $paymentLink = $this->paymentLinks->forInvoice($invoice);

        View::share([
            'invoice' => $invoice,
            'customFields' => $customFields,
            'documentFields' => $documentFields,
            'company_address' => $invoice->getCompanyAddress(),
            'shipping_address' => $invoice->getCustomerShippingAddress(),
            'billing_address' => $invoice->getCustomerBillingAddress(),
            'notes' => $invoice->getNotes(),
            'logo' => $logo ?? null,
            'taxes' => $taxes,
            'payment_link' => $paymentLink === null ? null : [
                'url' => $paymentLink,
                'qr' => $this->paymentLinks->printsQrCode($invoice->company_id) ? QrCode::svgDataUri($paymentLink) : null,
            ],
        ]);

        $templatePath = PdfTemplateUtils::resolveView('invoice', $invoiceTemplate, 'invoice1');

        // `?preview` hands back the raw HTML instead of a rendered PDF.
        $wantsHtmlPreview = request()->has('preview');

        if ($wantsHtmlPreview) {
            return view($templatePath);
        }

        $metadata = PdfMetadata::forDocument(
            __($invoice->isCreditNote() ? 'pdf_credit_note_label' : 'pdf_invoice_label'),
            $invoice->invoice_number,
            $company,
        );

        // Every delivery path (download, public link, customer portal, mail
        // attachment, archive) renders through here, so a module's e-invoice
        // XML reaches all of them or none.
        $attachment = $this->pdfAttachments->forInvoice($invoice->company_id, $invoice->id);

        if ($attachment === null) {
            return Pdf::loadView($templatePath, $metadata);
        }

        try {
            return Pdf::loadView($templatePath, $metadata, null, $attachment);
        } catch (Throwable $exception) {
            // A PDF service that rejects the attachment must not stop the
            // invoice from being delivered: the ordinary PDF goes out instead.
            report($exception);

            return Pdf::loadView($templatePath, $metadata);
        }
    }

    public function clone(Invoice $invoice): Invoice
    {
        $date = Carbon::now();

        $serial = (new SerialNumberService)
            ->setCompany($invoice->company_id)
            ->setCustomer($invoice->customer_id)
            ->setModel($invoice);
        $serial = $this->applyDocumentTypeNumbering($serial, $invoice->type)
            ->setNextNumbers();

        $dueDate = null;
        $autoDueDate = CompanySetting::getSetting('invoice_set_due_date_automatically', $invoice->company_id);

        if ($autoDueDate === 'YES') {
            $dueDateDays = (int) CompanySetting::getSetting('invoice_due_date_days', $invoice->company_id);
            $dueDate = Carbon::now()->addDays($dueDateDays)->format('Y-m-d');
        }

        $exchangeRate = $invoice->exchange_rate;

        // Columns the copy inherits unchanged. Everything outside this list is
        // either dated today, renumbered, or derived from the exchange rate.
        // The invoice's own payment link stays behind: it was made for that
        // invoice, and on the copy it would collect for the wrong one.
        $carriedOver = $invoice->only([
            'reference_number',
            'customer_id',
            'company_id',
            'template_name',
            'currency_id',
            'sub_total',
            'discount',
            'discount_type',
            'discount_val',
            'tax',
            'total',
            'tax_per_item',
            'discount_per_item',
            'notes',
            'sales_tax_type',
            'sales_tax_address_type',
        ]);

        $newInvoice = Invoice::create([
            'invoice_date' => $date->toDateString(),
            'due_date' => $dueDate,
            'invoice_number' => $serial->getNextNumber(),
            'sequence_number' => $serial->nextSequenceNumber,
            'customer_sequence_number' => $serial->nextCustomerSequenceNumber,
            'status' => Invoice::STATUS_DRAFT,
            'paid_status' => Invoice::STATUS_UNPAID,
            'due_amount' => $invoice->total,
            'exchange_rate' => $exchangeRate,
            'base_total' => MoneyConversion::toBaseMinor($invoice->total, $exchangeRate),
            'base_discount_val' => MoneyConversion::toBaseMinor($invoice->discount_val, $exchangeRate),
            'base_sub_total' => MoneyConversion::toBaseMinor($invoice->sub_total, $exchangeRate),
            'base_tax' => MoneyConversion::toBaseMinor($invoice->tax, $exchangeRate),
            'base_due_amount' => MoneyConversion::toBaseMinor($invoice->total, $exchangeRate),
            ...$carriedOver,
        ]);

        $newInvoice->unique_hash = PublicToken::make();
        $newInvoice->save();

        $invoice->load('items.taxes');
        $this->documentItemService->createItems($newInvoice, $this->documentItemService->itemsForCopy($invoice));

        if ($invoice->taxes) {
            $this->documentItemService->createTaxes($newInvoice, $invoice->taxes->toArray());
        }

        if ($invoice->fields()->exists()) {
            $customFields = $invoice->fields->map(fn ($answer) => [
                'id' => $answer->custom_field_id,
                'value' => $answer->defaultAnswer,
            ])->all();

            $this->customFieldValueWriter->attach($newInvoice, $customFields);
        }

        $this->audit->created($newInvoice, $this->auditSnapshots->invoice($newInvoice), ['cloned_from' => $invoice->id]);

        return $newInvoice;
    }

    public function convertToEstimate(Invoice $invoice): Estimate
    {
        $invoice->load(['items', 'items.taxes', 'customer', 'taxes']);

        $serial = (new SerialNumberService)
            ->setCompany($invoice->company_id)
            ->setCustomer($invoice->customer_id)
            ->setModel(new Estimate)
            ->setNextNumbers();

        $exchangeRate = $invoice->exchange_rate;

        // Columns the offer inherits unchanged from the document it replaces.
        $carriedOver = $invoice->only([
            'creator_id',
            'customer_id',
            'company_id',
            'currency_id',
            'sub_total',
            'discount',
            'discount_type',
            'discount_val',
            'tax',
            'total',
            'tax_per_item',
            'discount_per_item',
            'notes',
            'sales_tax_type',
            'sales_tax_address_type',
        ]);

        $estimate = Estimate::create([
            'estimate_date' => Carbon::now()->format('Y-m-d'),
            'expiry_date' => Carbon::now()->addDays(30)->format('Y-m-d'),
            'estimate_number' => $serial->getNextNumber(),
            'sequence_number' => $serial->nextSequenceNumber,
            'customer_sequence_number' => $serial->nextCustomerSequenceNumber,
            // A second, independent rendering of the same number format rather
            // than a copy of the number above.
            'reference_number' => $serial->getNextNumber(),
            'template_name' => $invoice->getEstimateTemplateName(),
            'status' => Estimate::STATUS_DRAFT,
            'exchange_rate' => $exchangeRate,
            'base_discount_val' => MoneyConversion::toBaseMinor($invoice->discount_val, $exchangeRate),
            'base_sub_total' => MoneyConversion::toBaseMinor($invoice->sub_total, $exchangeRate),
            'base_total' => MoneyConversion::toBaseMinor($invoice->total, $exchangeRate),
            'base_tax' => MoneyConversion::toBaseMinor($invoice->tax, $exchangeRate),
            ...$carriedOver,
        ]);

        $estimate->unique_hash = PublicToken::make();
        $estimate->save();

        $this->documentItemService->createItems($estimate, $this->documentItemService->itemsForCopy($invoice));

        if ($invoice->taxes) {
            $this->documentItemService->createTaxes($estimate, $invoice->taxes->toArray());
        }

        if ($invoice->fields()->exists()) {
            $customFields = $invoice->fields->map(fn ($answer) => [
                'id' => $answer->custom_field_id,
                'value' => $answer->defaultAnswer,
            ])->all();

            $this->customFieldValueWriter->attach($estimate, $customFields);
        }

        return $estimate;
    }

    public function changeStatus(Invoice $invoice, string $status): void
    {
        $auditBefore = $this->auditSnapshots->invoice($invoice);

        if ($status == Invoice::STATUS_SENT) {
            $invoice->status = Invoice::STATUS_SENT;
            $invoice->sent = true;
            $invoice->save();
        } elseif ($status == Invoice::STATUS_COMPLETED) {
            $paid = (int) $invoice->allocations()->sum('amount');
            $credited = $this->creditNoteService->creditedTotal($invoice);
            $outstanding = max(0, (int) $invoice->total - $paid - $credited);

            if (
                $outstanding !== 0
                || (int) $invoice->due_amount !== 0
                || (int) $invoice->base_due_amount !== 0
            ) {
                throw ValidationException::withMessages([
                    'status' => ['invoice_must_be_settled_before_completion'],
                ]);
            }

            $invoice->changeInvoiceStatus((int) $invoice->due_amount);
        }

        $this->audit->updated($invoice, $auditBefore, $this->auditSnapshots->invoice($invoice), action: 'status_changed');
    }

    // Hisabkitabb feature v1 changes — every document kind sharing the
    // invoices table numbers inside its own series (the credit-note
    // pattern): the sequence lookup is pinned to the row's `type`, and a
    // receipt reads its own `<type>_number_format` setting, falling back to
    // the invoice format until one is configured.
    private function applyDocumentTypeNumbering(SerialNumberService $serial, ?string $type): SerialNumberService
    {
        $type = $type ?: Invoice::TYPE_INVOICE;

        // HisabKitab feature — receipt documents get their own number sequence
        // only while the module is on; vanilla numbering otherwise.
        if (ModuleSwitch::lrReceipts() && in_array($type, Invoice::RECEIPT_TYPES, true)) {
            $serial->setSettingKey(strtolower($type).'_number_format');
        }

        return $serial->setSequenceScope(['type' => $type]);
    }
}
