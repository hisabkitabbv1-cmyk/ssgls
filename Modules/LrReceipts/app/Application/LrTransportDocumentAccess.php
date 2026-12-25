<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Contracts\TransportDocumentAccess;
use App\Domains\Sales\Models\Invoice;
use App\Support\Modules\ModuleSwitch;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Support\Abilities;
use Silber\Bouncer\BouncerFacade;

final class LrTransportDocumentAccess implements TransportDocumentAccess
{
    private const ABILITIES = [
        Invoice::TYPE_LR_RECEIPT => [
            'view' => Abilities::VIEW_LR_RECEIPTS,
            'create' => Abilities::CREATE_LR_RECEIPTS,
            'update' => Abilities::EDIT_LR_RECEIPTS,
            'delete' => Abilities::DELETE_LR_RECEIPTS,
            'send' => Abilities::SEND_LR_RECEIPTS,
        ],
        Invoice::TYPE_INVOICE_RECEIPT => [
            'view' => Abilities::VIEW_INVOICE_RECEIPTS,
            'create' => Abilities::CREATE_INVOICE_RECEIPTS,
            'update' => Abilities::EDIT_INVOICE_RECEIPTS,
            'delete' => Abilities::DELETE_INVOICE_RECEIPTS,
            'send' => Abilities::EDIT_INVOICE_RECEIPTS,
        ],
        Invoice::TYPE_LORRY_RECEIPT => [
            'view' => Abilities::VIEW_LORRY_RECEIPTS,
            'create' => Abilities::CREATE_LORRY_RECEIPTS,
            'update' => Abilities::EDIT_LORRY_RECEIPTS,
            'delete' => Abilities::DELETE_LORRY_RECEIPTS,
            'send' => Abilities::EDIT_LORRY_RECEIPTS,
        ],
    ];

    public function decide(User $user, string $action, ?Invoice $invoice = null, ?string $type = null): ?bool
    {
        $type ??= $invoice?->type;
        $ability = self::ABILITIES[$type][$action] ?? null;
        $companyId = $invoice?->company_id ?? request()->header('company');

        if ($ability === null || ($companyId && ! ModuleSwitch::on('LrReceipts', (int) $companyId))) {
            return null;
        }

        return BouncerFacade::can(Registry::abilityId(Abilities::SLUG, $ability));
    }

    public function financialVisibility(User $user, Invoice $invoice): ?array
    {
        if (! $invoice->isReceipt() || ! ModuleSwitch::on('LrReceipts', (int) $invoice->company_id)) {
            return null;
        }

        return [
            'revenue' => $this->allows(Abilities::VIEW_TRANSPORT_REVENUE),
            'costs' => $this->allows(Abilities::VIEW_TRANSPORT_COSTS),
            'profitability' => $this->allows(Abilities::VIEW_TRANSPORT_PROFITABILITY),
        ];
    }

    private function allows(string $ability): bool
    {
        return BouncerFacade::can(Registry::abilityId(Abilities::SLUG, $ability));
    }
}
