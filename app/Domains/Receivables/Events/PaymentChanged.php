<?php

namespace App\Domains\Receivables\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A staff member changed a payment's amount, contact, currency or allocations.
 */
class PaymentChanged
{
    use Dispatchable;

    /**
     * @param  list<string>  $changes
     */
    public function __construct(
        public readonly int $paymentId,
        public readonly int $companyId,
        public readonly ?int $actorId,
        public readonly array $changes,
    ) {}
}
