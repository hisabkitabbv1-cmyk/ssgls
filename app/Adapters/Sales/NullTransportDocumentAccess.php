<?php

namespace App\Adapters\Sales;

use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Contracts\TransportDocumentAccess;
use App\Domains\Sales\Models\Invoice;

final class NullTransportDocumentAccess implements TransportDocumentAccess
{
    public function decide(User $user, string $action, ?Invoice $invoice = null, ?string $type = null): ?bool
    {
        return null;
    }

    public function financialVisibility(User $user, Invoice $invoice): ?array
    {
        return null;
    }
}
