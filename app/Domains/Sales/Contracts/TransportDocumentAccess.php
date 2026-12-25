<?php

namespace App\Domains\Sales\Contracts;

use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Models\Invoice;

/**
 * Optional authorization and financial-field policy for Transport documents.
 * A null decision leaves ordinary InvoiceShelf authorization untouched.
 */
interface TransportDocumentAccess
{
    public function decide(User $user, string $action, ?Invoice $invoice = null, ?string $type = null): ?bool;

    /** @return array{revenue: bool, costs: bool, profitability: bool}|null */
    public function financialVisibility(User $user, Invoice $invoice): ?array;
}
