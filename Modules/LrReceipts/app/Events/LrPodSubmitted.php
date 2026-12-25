<?php

namespace Modules\LrReceipts\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** A customer has submitted a POD that dispatch staff must review. */
final class LrPodSubmitted
{
    use Dispatchable;

    public function __construct(
        public readonly int $invoiceId,
        public readonly int $companyId,
        public readonly int $mediaId,
    ) {}
}
