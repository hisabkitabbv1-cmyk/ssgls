<?php

// HisabKitab feature — this file carries HisabKitab changes.

namespace App\Domains\Receivables\Application;

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Metadata\Contracts\CustomFieldValueWriter;
use App\Domains\Receivables\Contracts\PaymentEmailSender;
use App\Domains\Receivables\Contracts\PaymentExchangeRateRecorder;
use App\Domains\Receivables\Contracts\PaymentNumberAssigner;
use App\Domains\Receivables\Contracts\PaymentPdfDataProvider;
use App\Domains\Receivables\Events\PaymentChanged;
use App\Domains\Receivables\Events\PaymentRecorded;
use App\Domains\Receivables\Models\Payment;
use App\Platform\Audit\Application\AuditRecorder;
use App\Platform\Audit\Application\AuditSnapshot;
use App\Platform\Mail\Contracts\MailConfigurator;
use App\Platform\Pdf\Application\PdfFilenameService;
use App\Platform\Pdf\Facades\Pdf;
use App\Platform\Pdf\Rendering\PdfMetadata;
use App\Platform\Pdf\Rendering\PdfTemplateUtils;
use App\Support\PublicToken;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService implements PaymentPdfDataProvider
{
    public function __construct(
        private readonly PaymentAllocationService $paymentAllocationService,
        private readonly MailConfigurator $mailConfigurator,
        private readonly CustomFieldValueWriter $customFieldValueWriter,
        private readonly PaymentNumberAssigner $paymentNumberAssigner,
        private readonly PaymentExchangeRateRecorder $paymentExchangeRateRecorder,
        private readonly PaymentEmailSender $paymentEmailSender,
        private readonly PdfFilenameService $pdfFilenames,
        private readonly AuditRecorder $audit,
        private readonly AuditSnapshot $auditSnapshots,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array{invoice_id: int, amount: int}>  $allocations
     */
    public function create(
        array $attributes,
        array $allocations = [],
        ?iterable $customFields = null,
    ): Payment {
        $payment = DB::transaction(function () use ($attributes, $allocations, $customFields): Payment {
            $payment = Payment::create($attributes);
            $payment->unique_hash = PublicToken::make();

            $numbering = $this->paymentNumberAssigner->next(
                $payment,
                (int) $payment->company_id,
                (int) $payment->customer_id,
            );

            $payment->sequence_number = $numbering->sequence;
            $payment->customer_sequence_number = $numbering->customerSequence;
            $payment->save();

            $this->paymentAllocationService->replace($payment, $allocations, consolidatePaidNotice: true);

            $companyCurrency = CompanySetting::getSetting('currency', $payment->company_id);

            if ((string) $payment->currency_id !== $companyCurrency) {
                $this->paymentExchangeRateRecorder->record($payment);
            }

            if ($customFields) {
                $this->customFieldValueWriter->attach($payment, $customFields);
            }

            return $payment;
        });

        // Only a staff member counts as whoever recorded it: inside the
        // customer portal the signed-in account is the customer paying.
        $actor = Auth::user();
        $actorId = $actor instanceof User ? (int) $actor->getKey() : null;
        DB::afterCommit(fn () => PaymentRecorded::dispatch((int) $payment->id, (int) $payment->company_id, $actorId));

        $payment = $this->loadPayment($payment);
        $this->audit->created($payment, $this->auditSnapshots->payment($payment));

        return $payment;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array{invoice_id: int, amount: int}>  $allocations
     */
    public function update(
        Payment $payment,
        array $attributes,
        bool $replaceAllocations,
        array $allocations = [],
        ?iterable $customFields = null,
    ): Payment {
        $auditBefore = $this->auditSnapshots->payment($payment);
        $original = $payment->only(['customer_id', 'currency_id', 'amount', 'tds_amount', 'other_deduction_amount']);
        $originalAllocations = $this->allocationSnapshot($payment);

        $payment = DB::transaction(function () use ($payment, $attributes, $replaceAllocations, $allocations, $customFields): Payment {
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $targetAllocations = $replaceAllocations
                ? $allocations
                : $lockedPayment->allocations()
                    ->get(['invoice_id', 'amount', 'tds_amount'])
                    ->map(fn ($allocation) => [
                        'invoice_id' => (int) $allocation->invoice_id,
                        'amount' => (int) $allocation->amount,
                        'tds_amount' => (int) ($allocation->tds_amount ?? 0),
                    ])
                    ->all();
            $customerChanged = (int) $lockedPayment->customer_id !== (int) $attributes['customer_id'];

            if ($customerChanged && $targetAllocations !== []) {
                throw ValidationException::withMessages([
                    'customer_id' => ['payment_customer_change_requires_unallocated_credit'],
                ]);
            }

            $numbering = $this->paymentNumberAssigner->next(
                $lockedPayment,
                (int) $lockedPayment->company_id,
                (int) $attributes['customer_id'],
            );

            $attributes['customer_sequence_number'] = $numbering->customerSequence;
            $lockedPayment->update($attributes);
            $this->paymentAllocationService->replace($lockedPayment, $targetAllocations);

            $companyCurrency = CompanySetting::getSetting('currency', $lockedPayment->company_id);

            if ((string) $lockedPayment->currency_id !== $companyCurrency) {
                $this->paymentExchangeRateRecorder->record($lockedPayment);
            }

            if ($customFields) {
                $this->customFieldValueWriter->update($lockedPayment, $customFields);
            }

            return $lockedPayment;
        });

        $changes = $this->materialChanges($payment, $original, $originalAllocations);
        $this->dispatchPaymentChanged($payment, $changes);

        $payment = $this->loadPayment($payment);
        $this->audit->updated($payment, $auditBefore, $this->auditSnapshots->payment($payment));

        return $payment;
    }

    /**
     * Replace allocations through the same material-change path as a full edit.
     */
    public function replaceAllocations(Payment $payment, array $allocations): Payment
    {
        $auditBefore = $this->auditSnapshots->payment($payment);
        $originalAllocations = $this->allocationSnapshot($payment);
        $payment = $this->paymentAllocationService->replace($payment, $allocations);
        $changes = $originalAllocations !== $this->allocationSnapshot($payment) ? ['allocations'] : [];
        $this->dispatchPaymentChanged($payment, $changes);

        $payment = $this->loadPayment($payment);
        $this->audit->updated($payment, $auditBefore, $this->auditSnapshots->payment($payment), action: 'allocations_changed');

        return $payment;
    }

    public function delete(Collection $ids): bool
    {
        DB::transaction(function () use ($ids): void {
            foreach ($ids->sort() as $id) {
                $payment = Payment::query()->whereKey($id)->lockForUpdate()->first();

                if (! $payment) {
                    continue;
                }

                $auditSnapshot = $this->auditSnapshots->payment($payment);
                $this->paymentAllocationService->replace($payment, []);
                $payment->delete();
                $this->audit->deleted($payment, $auditSnapshot);
            }
        });

        return true;
    }

    public function sendPaymentData(Payment $payment, array $data): array
    {
        $data['payment'] = $payment->toArray();
        $data['user'] = $payment->customer->toArray();
        $data['company'] = Company::find($payment->company_id);
        $data['body'] = $payment->getEmailBody($data['body']);
        $data['attach'] = [
            'data' => $payment->getEmailAttachmentSetting() ? $this->getPdfData($payment) : null,
            'filename' => $this->pdfFilenames->filename($payment, 'payment'),
        ];

        return $data;
    }

    public function send(Payment $payment, array $data): array
    {
        $data = $this->sendPaymentData($payment, $data);

        $this->mailConfigurator->applyCompanyConfig($payment->company_id);

        $this->paymentEmailSender->send($data);
        $this->audit->action($payment, 'sent');

        return [
            'success' => true,
        ];
    }

    public function getPdfData(Payment $payment): mixed
    {
        $payment->loadMissing(['allocations.invoice.currency', 'allocations.invoice.items']);

        $company = Company::find($payment->company_id);

        // Render in the company's configured language, not the requester's.
        \App::setLocale(CompanySetting::getSetting('language', $company->id));

        $logo = $company->logo_path;
        $shared = [
            'payment' => $payment,
            'company_address' => $payment->getCompanyAddress(),
            'billing_address' => $payment->getCustomerBillingAddress(),
            'notes' => $payment->getNotes(),
            'logo' => $logo ?? null,
        ];
        view()->share($shared);

        $templatePath = PdfTemplateUtils::resolveView('payment', 'payment');

        if (request()->has('preview')) {
            return view($templatePath);
        }

        return Pdf::loadView($templatePath, PdfMetadata::forDocument(
            __('pdf_payment_label'),
            $payment->payment_number,
            $company,
        ));
    }

    /**
     * @return list<array{invoice_id: int, amount: int, tds_amount: int, other_deduction_amount: int}>
     */
    private function allocationSnapshot(Payment $payment): array
    {
        return $payment->allocations()
            ->get(['invoice_id', 'amount', 'tds_amount', 'other_deduction_amount'])
            ->map(fn ($allocation): array => [
                'invoice_id' => (int) $allocation->invoice_id,
                'amount' => (int) $allocation->amount,
                'tds_amount' => (int) ($allocation->tds_amount ?? 0),
                'other_deduction_amount' => (int) ($allocation->other_deduction_amount ?? 0),
            ])
            ->sortBy('invoice_id')
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $original
     * @param  list<array<string, int>>  $originalAllocations
     * @return list<string>
     */
    private function materialChanges(Payment $payment, array $original, array $originalAllocations): array
    {
        $changes = [];

        foreach (['customer_id', 'currency_id', 'amount', 'tds_amount', 'other_deduction_amount'] as $field) {
            if ((string) ($original[$field] ?? '') !== (string) ($payment->getAttribute($field) ?? '')) {
                $changes[] = $field;
            }
        }

        if ($originalAllocations !== $this->allocationSnapshot($payment)) {
            $changes[] = 'allocations';
        }

        return $changes;
    }

    /**
     * @param  list<string>  $changes
     */
    private function dispatchPaymentChanged(Payment $payment, array $changes): void
    {
        if ($changes === []) {
            return;
        }

        $actor = Auth::user();
        $actorId = $actor instanceof User ? (int) $actor->getKey() : null;
        DB::afterCommit(fn () => PaymentChanged::dispatch(
            (int) $payment->id,
            (int) $payment->company_id,
            $actorId,
            $changes,
        ));
    }

    private function loadPayment(Payment $payment): Payment
    {
        return Payment::with([
            'customer',
            'allocations.invoice',
            'paymentMethod',
            'fields',
        ])->findOrFail($payment->id);
    }
}
