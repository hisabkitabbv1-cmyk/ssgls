<?php

namespace App\Domains\Contacts\Http\Controllers\CustomerPortal;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Contacts\Http\Resources\CustomerPortal\CustomerResource;
use App\Domains\Money\Models\Currency;
use App\Platform\Http\Controller;
use App\Platform\Modules\Models\Module;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The single call the portal SPA makes once a portal session exists.
 *
 * It answers with the signed-in contact plus, in the response meta, the few
 * ambient facts the shell cannot render without: its navigation entries, the
 * contact's own currency, the currency the company keeps its books in, the
 * names of the enabled modules and the company's language.
 */
class BootstrapController extends Controller
{
    /**
     * Build the portal boot payload.
     *
     * @return Response
     */
    public function __invoke(Request $request)
    {
        $customer = auth('customer')->user();

        // Flatten the registered portal menu to plain title/link pairs. The
        // per-item signed-in check is how this has always been written; it also
        // means $menu is never assigned - and therefore reads as undefined - if
        // the menu happens to carry no items at all. Left as is on purpose.
        $companyId = $customer->company_id;
        $transportMode = ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, $companyId);

        // HisabKitab feature — the vanilla portal belongs to Invoice-mode
        // companies. Transport companies see their customer-facing documents:
        // invoice receipts, LR receipts and quotations, in that order.
        $portalMenu = \Menu::get('customer_portal_menu');
        $menu = [];

        foreach ($portalMenu->items->toArray() as $entry) {
            if (! $customer) {
                continue;
            }

            $title = $entry->title;
            $link = $entry->link->path['url'];

            if ($transportMode) {
                if ($link === '/customer/invoices') {
                    $title = 'invoice_receipts.title';
                } elseif ($link === '/customer/estimates') {
                    $title = 'quotations.title';
                }

                $menu[] = ['title' => $title, 'link' => $link];

                if ($link === '/customer/invoices') {
                    $menu[] = ['title' => 'lr_receipts.title', 'link' => '/customer/lr-receipts'];
                    $menu[] = ['title' => 'customer_portal.shipment_tracking.menu', 'link' => '/customer/shipment-tracking'];
                }

                continue;
            }

            $menu[] = ['title' => $title, 'link' => $link];
        }

        $bookkeepingCurrency = CompanySetting::getSetting('currency', $companyId);
        $contactCurrency = Currency::find($customer->currency_id);
        $enabledModules = Module::query()->where('enabled', true)->get()
            ->filter(fn ($module) => ModuleSwitch::on($module->name, $companyId))
            ->pluck('name')
            ->values();

        return CustomerResource::make($customer)->additional([
            'meta' => [
                'menu' => $menu,
                'current_customer_currency' => $contactCurrency,
                'current_company_currency' => $bookkeepingCurrency ? Currency::find($bookkeepingCurrency) : null,
                'modules' => $enabledModules,
                'transport_mode' => $transportMode,
                'current_company_language' => CompanySetting::getSetting('language', $companyId),
            ],
        ]);
    }
}
