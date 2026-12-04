<?php

// HisabKitab feature

namespace App\Domains\Purchases\Application;

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Purchases\Mail\SendSupplierPaymentMail;
use App\Domains\Purchases\Models\Bill;
use App\Domains\Purchases\Models\SupplierPayment;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Pdf\Facades\Pdf;
use App\Platform\Pdf\Rendering\PdfMetadata;
use App\Platform\Pdf\Rendering\PdfTemplateUtils;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * The receipt side of a supplier payment: the PDF a company hands its
 * supplier for money paid out, and the email that carries it. It mirrors what
 * a sales payment does for a customer, with the supplier standing in for the
 * customer and bills standing in for invoices.
 */
class SupplierPaymentReceiptService
{
    /**
     * The rendered receipt, or the view data when a preview is asked for.
     */
    public function getPdfData(SupplierPayment $payment): mixed
    {
        $payment->loadMissing('allocations.bill.currency', 'paymentMethod', 'supplier');

        $company = Company::find($payment->company_id);

        // Render in the company's configured language, not the requester's.
        App::setLocale(CompanySetting::getSetting('language', $company->id));

        // HisabKitab feature — a challan payment's receipt carries the whole
        // story: the advance and the final settlement together, and the LR it
        // all belongs to.
        $context = $this->challanContext($payment);

        view()->share([
            'payment' => $payment,
            'company' => $company,
            'company_address' => $company?->name,
            'supplier_address' => $payment->getSupplierAddress(),
            'notes' => $payment->notes,
            'logo' => $company?->logo_path ?? null,
            'challan' => $context['challan'] ?? null,
            'challanPayments' => $context['challanPayments'] ?? [],
            'challanTotal' => $context['challanTotal'] ?? 0,
            'challanTotalAmount' => $context['totalAmount'] ?? null,
            'receiptNote' => $this->receiptNote($context, $payment),
        ]);

        $templatePath = PdfTemplateUtils::resolveView('payment', 'supplier_payment');

        if (request()->has('preview')) {
            return view($templatePath);
        }

        return Pdf::loadView($templatePath, PdfMetadata::forDocument(
            __('pdf_payment_label'),
            $payment->number,
            $company,
        ));
    }

    /**
     * HisabKitab feature — the challan a payment settles, with every payment
     * made against it and what they add up to, so any one receipt tells the
     * whole story.
     *
     * The challan is found two ways: through the links the sync keeps on it,
     * or — the legacy case — through the bill it shares with the payment, the
     * way the old module recorded its advances. The records then come from
     * both the links and the bill's allocations, so a legacy payment the
     * challan never carried a link to still shows. The earliest record a role
     * was never given is the advance; the rest settle the balance.
     *
     * @return array{challan: Invoice, challanPayments: array<int, array{role: string, payment: SupplierPayment}>, challanTotal: int}|null
     */
    /**
     * HisabKitab feature — the closing note a challan receipt carries in
     * place of the payment's own mechanical note: what was received, what (if
     * anything) is still due or held as advance credit, and a thank-you. A
     * payment no challan claims keeps its own notes.
     *
     * @param  array<string, mixed>|null  $context
     */
    private function receiptNote(?array $context, SupplierPayment $payment): ?string
    {
        if (! $context) {
            return null;
        }

        $challan = $context['challan'];

        $reference = 'Challan '.e((string) $challan->invoice_number);

        if (trim((string) $challan->tr_received_no_bilties) !== '') {
            $reference = 'LR '.e((string) $challan->tr_received_no_bilties).' ('.$reference.')';
        }

        $parts = [
            __('pdf_note_payment_received', [
                'amount' => format_money_pdf($context['challanTotal'], $payment->currency),
                'reference' => $reference,
            ]),
        ];

        $balance = (int) $context['totalAmount'] - (int) $context['challanTotal'];

        if ($balance > 0) {
            $parts[] = __('pdf_note_due_remaining', [
                'amount' => format_money_pdf($balance, $payment->currency),
            ]);
        }

        if ($balance < 0) {
            $parts[] = __('pdf_note_advance_credit', [
                'amount' => format_money_pdf(abs($balance), $payment->currency),
            ]);
        }

        $parts[] = __('pdf_note_thanks');

        return implode(' ', $parts);
    }

    public function challanContext(SupplierPayment $payment): ?array
    {
        $challan = Invoice::query()
            ->where('type', Invoice::TYPE_LORRY_RECEIPT)
            ->where(function ($query) use ($payment): void {
                $query->where('tr_advance_supplier_payment_id', $payment->id)
                    ->orWhere('tr_final_supplier_payment_id', $payment->id);
            })
            ->first();

        if (! $challan) {
            // A payment the challan never linked — the old module's way — is
            // still one of its own when it settles the challan's bill.
            $challan = Invoice::query()
                ->where('type', Invoice::TYPE_LORRY_RECEIPT)
                ->whereIn('tr_bill_id', $payment->allocations()->pluck('bill_id'))
                ->first();
        }

        if (! $challan) {
            return null;
        }

        $records = collect();

        foreach (['tr_advance_supplier_payment_id' => 'advance', 'tr_final_supplier_payment_id' => 'final'] as $column => $role) {
            if (! $challan->{$column}) {
                continue;
            }

            $related = SupplierPayment::query()->with('paymentMethod')->find($challan->{$column});

            if ($related) {
                $records->put($related->id, ['role' => $role, 'payment' => $related]);
            }
        }

        if ($challan->tr_bill_id) {
            $bill = Bill::query()->with('paymentAllocations')->find($challan->tr_bill_id);

            foreach ($bill?->paymentAllocations ?? [] as $allocation) {
                if ($records->has($allocation->supplier_payment_id)) {
                    continue;
                }

                $related = SupplierPayment::query()->with('paymentMethod')->find($allocation->supplier_payment_id);

                if ($related) {
                    $records->put($related->id, ['role' => null, 'payment' => $related]);
                }
            }
        }

        $hasAdvance = $records->contains(fn (array $row): bool => $row['role'] === 'advance');

        // The mode of each record comes from the challan's own payment
        // method fields — the advance's method beside its bank and date, the
        // final's beside its own — falling back to what the payment itself
        // carries.
        $methodNames = collect();

        $methodIds = array_filter([
            (int) $challan->tr_advance_payment_method_id,
            (int) $challan->tr_final_payment_method_id,
        ]);

        if ($methodIds !== []) {
            $methodNames = DB::table('payment_methods')->whereIn('id', $methodIds)->pluck('name', 'id');
        }

        $challanPayments = $records
            ->sortBy(fn (array $row): array => [$row['payment']->payment_date, $row['payment']->id])
            ->values()
            ->map(function (array $row, int $index) use ($hasAdvance, $methodNames, $challan): array {
                $row['role'] ??= (! $hasAdvance && $index === 0) ? 'advance' : 'final';

                $challanMethodId = (int) ($row['role'] === 'advance'
                    ? $challan->tr_advance_payment_method_id
                    : $challan->tr_final_payment_method_id);

                $row['method'] = $methodNames->get($challanMethodId)
                    ?? $row['payment']->paymentMethod?->name
                    ?? null;

                return $row;
            })
            ->all();

        return [
            'challan' => $challan,
            'challanPayments' => $challanPayments,
            'challanTotal' => array_sum(array_map(fn (array $row): int => (int) $row['payment']->amount, $challanPayments)),
            // What the challan came to — the bill it posted, or its own
            // figures when no bill stands behind it — so the receipt can
            // square it against what was paid: a due amount left over, or an
            // advance received back.
            'totalAmount' => $challan->tr_bill_id
                ? (int) (Bill::query()->find($challan->tr_bill_id)?->total ?? 0)
                : (int) $challan->tr_advance_amount + (int) $challan->tr_net_amount_payable,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function sendPaymentData(SupplierPayment $payment, array $data): array
    {
        $data['payment'] = $payment->toArray();
        $data['user'] = $payment->supplier?->toArray() ?? [];
        $data['company'] = Company::find($payment->company_id);
        $data['attach']['data'] = CompanySetting::getSetting('payment_email_attachment', $payment->company_id) != 'NO'
            ? $this->getPdfData($payment)
            : null;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, bool>
     */
    public function send(SupplierPayment $payment, array $data): array
    {
        $data = $this->sendPaymentData($payment, $data);

        $mail = Mail::to($data['to']);

        if (! empty($data['cc'])) {
            $mail->cc($data['cc']);
        }

        if (! empty($data['bcc'])) {
            $mail->bcc($data['bcc']);
        }

        $mail->send(new SendSupplierPaymentMail($data));

        return ['success' => true];
    }
}
