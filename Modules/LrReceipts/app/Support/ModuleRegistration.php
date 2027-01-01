<?php

declare(strict_types=1);

namespace Modules\LrReceipts\Support;

use InvoiceShelf\Modules\Registry;

final class ModuleRegistration
{
    public static function register(string $modulePath): void
    {
        Registry::registerScript('lr-receipts', $modulePath.'/dist/init.js');
        Registry::registerStyle('lr-receipts', $modulePath.'/dist/style.css');

        self::registerMenu();

        self::registerAbilities();
    }

    /**
     * Module menu entries live in the host's main group.
     *
     * HisabKitab feature — LR Dispatch Board sidebar entry.
     */
    private static function registerMenu(): void
    {
        Registry::registerMenu('lr-receipts.dispatch-board', [
            // A plain string: the bootstrap translates menu titles through the
            // host's translator, which has no `lrreceipts::` namespace.
            'title' => 'Trips',
            'link' => '/admin/modules/lr-receipts/dispatch-board',
            'icon' => 'TruckIcon',
            'group' => 'main',
            'group_label' => '',
            'priority' => 45,
            'ability' => Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD),
        ]);
    }

    /**
     * The abilities the module contributes, with their dependency edges.
     */
    private static function registerAbilities(): void
    {
        $id = fn (string $ability): string => Registry::abilityId(Abilities::SLUG, $ability);
        $documents = [
            ['lr', 'LR receipts', Abilities::VIEW_LR_RECEIPTS, Abilities::CREATE_LR_RECEIPTS, Abilities::EDIT_LR_RECEIPTS, Abilities::DELETE_LR_RECEIPTS],
            ['invoice', 'Invoice Receipts', Abilities::VIEW_INVOICE_RECEIPTS, Abilities::CREATE_INVOICE_RECEIPTS, Abilities::EDIT_INVOICE_RECEIPTS, Abilities::DELETE_INVOICE_RECEIPTS],
            ['lorry', 'Lorry Receipts', Abilities::VIEW_LORRY_RECEIPTS, Abilities::CREATE_LORRY_RECEIPTS, Abilities::EDIT_LORRY_RECEIPTS, Abilities::DELETE_LORRY_RECEIPTS],
        ];
        $abilities = [];

        foreach ($documents as [, $label, $view, $create, $edit, $delete]) {
            $abilities[] = [$view, 'View '.$label, []];
            $abilities[] = [$create, 'Create '.$label, [$id($view), $id(Abilities::VIEW_PARTY_PROFILES), ...Abilities::HOST_SUPPORTING_DEPENDENCIES]];
            $abilities[] = [$edit, 'Edit '.$label, [$id($view), $id(Abilities::VIEW_PARTY_PROFILES), ...Abilities::HOST_SUPPORTING_DEPENDENCIES]];
            $abilities[] = [$delete, 'Delete '.$label, [$id($view)]];
        }

        $abilities = [
            ...$abilities,
            [Abilities::SEND_LR_RECEIPTS, 'Send LR receipts', [$id(Abilities::VIEW_LR_RECEIPTS)]],
            [Abilities::VIEW_PARTY_PROFILES, 'View lorry party profiles', []],
            [Abilities::MANAGE_PARTY_PROFILES, 'Manage lorry party profiles', [$id(Abilities::VIEW_PARTY_PROFILES)]],
            [Abilities::VIEW_DISPATCH_BOARD, 'View dispatch board', [$id(Abilities::VIEW_LR_RECEIPTS)]],
            [Abilities::MANAGE_DISPATCH, 'Manage LR dispatch', [$id(Abilities::VIEW_DISPATCH_BOARD)]],
            [Abilities::MANAGE_TRIPS, 'Manage transport Trips', [$id(Abilities::VIEW_DISPATCH_BOARD)]],
            [Abilities::MANAGE_VEHICLES, 'Manage transport vehicles', [$id(Abilities::VIEW_DISPATCH_BOARD)]],
            [Abilities::RECORD_DELIVERY, 'Record delivery outcomes', [$id(Abilities::VIEW_DISPATCH_BOARD)]],
            [Abilities::MANAGE_TRANSFERS, 'Manage LR transfers', [$id(Abilities::VIEW_DISPATCH_BOARD)]],
            [Abilities::MANAGE_TRIP_EXPENSES, 'Manage Trip expenses', [$id(Abilities::VIEW_TRANSPORT_COSTS)]],
            [Abilities::MANAGE_POD, 'Manage proof of delivery', [$id(Abilities::VIEW_LR_RECEIPTS)]],
            [Abilities::REVIEW_POD, 'Review proof of delivery', [$id(Abilities::VIEW_LR_RECEIPTS)]],
            [Abilities::VIEW_TRANSPORT_REVENUE, 'View Transport revenue', [$id(Abilities::VIEW_LR_RECEIPTS), $id(Abilities::VIEW_INVOICE_RECEIPTS)]],
            [Abilities::VIEW_TRANSPORT_COSTS, 'View Transport costs', [$id(Abilities::VIEW_LORRY_RECEIPTS)]],
            [Abilities::VIEW_TRANSPORT_PROFITABILITY, 'View Transport profitability', [$id(Abilities::VIEW_TRANSPORT_REVENUE), $id(Abilities::VIEW_TRANSPORT_COSTS)]],
            [Abilities::VIEW_TRANSPORT_TRACKING, 'View Transport tracking', [$id(Abilities::VIEW_DISPATCH_BOARD), $id(Abilities::VIEW_LORRY_RECEIPTS)]],
            [Abilities::MANAGE_TRANSPORT_TRACKING, 'Manage Transport tracking', [$id(Abilities::VIEW_TRANSPORT_TRACKING)]],
        ];

        foreach ($abilities as [$ability, $name, $dependsOn]) {
            Registry::registerAbility(Abilities::SLUG, [
                'ability' => $ability,
                'name' => $name,
                'depends_on' => $dependsOn,
            ]);
        }
    }
}
