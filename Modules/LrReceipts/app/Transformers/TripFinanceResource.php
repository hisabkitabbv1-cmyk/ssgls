<?php

namespace Modules\LrReceipts\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Support\Abilities;

class TripFinanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $canRevenue = $request->user()?->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_REVENUE));
        $canCosts = $request->user()?->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_COSTS));
        $canProfit = $request->user()?->can(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_TRANSPORT_PROFITABILITY));

        return [
            'permissions' => [
                'supplier' => $canCosts,
                'revenue' => $canRevenue,
                'profit_loss' => $canProfit,
                'create_invoice_receipt' => $request->user()?->can(Registry::abilityId(Abilities::SLUG, Abilities::CREATE_INVOICE_RECEIPTS)) ?? false,
                'edit_lorry_receipt' => $request->user()?->can(Registry::abilityId(Abilities::SLUG, Abilities::EDIT_LORRY_RECEIPTS)) ?? false,
                'edit_lr_receipt' => $request->user()?->can(Registry::abilityId(Abilities::SLUG, Abilities::EDIT_LR_RECEIPTS)) ?? false,
            ],
            'supplier' => $canCosts ? $this->resource['supplier'] : null,
            'invoice_receipts' => $canRevenue ? $this->resource['invoice_receipts'] : [],
            'lr_invoice_lines' => $canRevenue ? $this->resource['lr_invoice_lines'] : [],
            'customer_payments' => $canRevenue ? $this->resource['customer_payments'] : [],
            'profit_loss' => $canProfit ? $this->resource['profit_loss'] : null,
            'unbilled_lrs' => ($canRevenue || ($request->user()?->can(Registry::abilityId(Abilities::SLUG, Abilities::CREATE_INVOICE_RECEIPTS)) ?? false))
                ? $this->resource['unbilled_lrs']
                : [],
        ];
    }
}
