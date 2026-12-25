<?php

namespace App\Domains\Sales\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A staff member changed material financial or dispatch details.
 */
class InvoiceChanged
{
    use Dispatchable;

    /**
     * @param  list<string>  $changes
     */
    public function __construct(
        public readonly int $invoiceId,
        public readonly int $companyId,
        public readonly ?int $actorId,
        public readonly array $changes,
    ) {}
}
