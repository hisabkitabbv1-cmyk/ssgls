<?php

namespace App\Domains\Sales\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A staff member created an invoice or transport document.
 */
class InvoiceCreated
{
    use Dispatchable;

    public function __construct(
        public readonly int $invoiceId,
        public readonly int $companyId,
        public readonly ?int $actorId,
    ) {}
}
