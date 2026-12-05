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
            'title' => 'Dispatch Board',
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
        $viewReceipts = Registry::abilityId(Abilities::SLUG, Abilities::VIEW_RECEIPTS);

        $abilities = [
            [Abilities::VIEW_RECEIPTS, 'View receipts', [Abilities::HOST_VIEW_INVOICE]],
            [Abilities::CREATE_RECEIPTS, 'Create receipts', [$viewReceipts, Abilities::HOST_CREATE_INVOICE]],
            [Abilities::EDIT_RECEIPTS, 'Edit receipts', [$viewReceipts, Abilities::HOST_EDIT_INVOICE]],
            [Abilities::DELETE_RECEIPTS, 'Delete receipts', [$viewReceipts]],
            [Abilities::MANAGE_PARTY_PROFILES, 'Manage lorry party profiles', [$viewReceipts]],
            [Abilities::VIEW_DISPATCH_BOARD, 'View dispatch board', []],
            [Abilities::MANAGE_DISPATCH, 'Manage LR dispatch', [Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD)]],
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
