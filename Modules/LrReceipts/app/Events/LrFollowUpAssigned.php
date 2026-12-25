<?php

namespace Modules\LrReceipts\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** A company member has newly been assigned an LR follow-up. */
final class LrFollowUpAssigned
{
    use Dispatchable;

    public function __construct(
        public readonly int $invoiceId,
        public readonly int $companyId,
        public readonly int $assigneeId,
        public readonly int $actorId,
    ) {}
}
