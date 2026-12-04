<?php

// HisabKitab feature

namespace App\Domains\Purchases\Mail;

use App\Domains\Purchases\Models\SupplierPayment;
use App\Platform\Mail\Application\OutgoingSender;
use App\Platform\Mail\Contracts\EmailLogWriter;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * A supplier payment's receipt as its supplier receives it: the mirror of
 * SendPaymentMail, with the supplier standing in for the customer.
 *
 * The send is written to the email log first, the way the sales receipt does,
 * and the PDF rides along whenever the caller left a renderer under
 * `attach.data` — the company's attachment setting talking, decided upstream.
 * When no PDF is attached, the button links to the receipt behind its hash.
 */
class SendSupplierPaymentMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public $data = [];

    /**
     * @param  array  $data  sender and recipients, the already-interpolated
     *                       subject and body, the payment payload, and the
     *                       optional PDF renderer under `attach.data`
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * @return $this
     */
    public function build()
    {
        $this->data['url'] = $this->logDelivery();

        $payload = $this->data;

        $message = OutgoingSender::apply($this, $payload['from'], config('mail.from.name'))
            ->subject($payload['subject'])
            ->markdown('emails.send.payment', [
                // Passed as a list, not as a keyed array, matching the way
                // SendPaymentMail hands it over; the view reads $data.
                'data',
                $this->data,
            ]);

        $renderer = $payload['attach']['data'] ?? null;

        if ($renderer) {
            $message->attachData(
                $renderer->output(),
                $payload['payment']['number'].'.pdf'
            );
        }

        return $message;
    }

    /**
     * Write the outgoing message to the email log and give back the link that
     * stands in for it in the receipt button.
     */
    private function logDelivery(): string
    {
        $payload = $this->data;
        $receipt = SupplierPayment::findOrFail($payload['payment']['id']);

        app(EmailLogWriter::class)->record($receipt, [
            'from' => $payload['from'],
            'to' => $payload['to'],
            'cc' => $payload['cc'] ?? null,
            'bcc' => $payload['bcc'] ?? null,
            'subject' => $payload['subject'],
            'body' => $payload['body'],
        ]);

        return $receipt->paymentPdfUrl;
    }
}
