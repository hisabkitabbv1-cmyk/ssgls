<?php

declare(strict_types=1);

namespace Modules\LrReceipts\Support;

/**
 * Ability names the LR Receipts module contributes to the host catalogue.
 *
 * `Registry::registerAbility()` namespaces every module ability as
 * `{slug}:{ability}`; build the stored id with
 * `Registry::abilityId(Abilities::SLUG, ...)` where the namespaced form is
 * needed, such as a frontend route's `meta.ability`.
 */
final class Abilities
{
    public const SLUG = 'lr-receipts';

    public const VIEW_LR_RECEIPTS = 'view-lr-receipts';

    public const CREATE_LR_RECEIPTS = 'create-lr-receipts';

    public const EDIT_LR_RECEIPTS = 'edit-lr-receipts';

    public const DELETE_LR_RECEIPTS = 'delete-lr-receipts';

    public const SEND_LR_RECEIPTS = 'send-lr-receipts';

    public const VIEW_INVOICE_RECEIPTS = 'view-invoice-receipts';

    public const CREATE_INVOICE_RECEIPTS = 'create-invoice-receipts';

    public const EDIT_INVOICE_RECEIPTS = 'edit-invoice-receipts';

    public const DELETE_INVOICE_RECEIPTS = 'delete-invoice-receipts';

    public const VIEW_LORRY_RECEIPTS = 'view-lorry-receipts';

    public const CREATE_LORRY_RECEIPTS = 'create-lorry-receipts';

    public const EDIT_LORRY_RECEIPTS = 'edit-lorry-receipts';

    public const DELETE_LORRY_RECEIPTS = 'delete-lorry-receipts';

    public const VIEW_PARTY_PROFILES = 'view-party-profiles';

    public const MANAGE_PARTY_PROFILES = 'manage-party-profiles';

    public const VIEW_DISPATCH_BOARD = 'view-dispatch-board';

    public const MANAGE_DISPATCH = 'manage-dispatch';

    public const MANAGE_TRIPS = 'manage-trips';

    public const MANAGE_VEHICLES = 'manage-vehicles';

    public const RECORD_DELIVERY = 'record-delivery';

    public const MANAGE_TRANSFERS = 'manage-transfers';

    public const MANAGE_TRIP_EXPENSES = 'manage-trip-expenses';

    public const MANAGE_POD = 'manage-pod';

    public const REVIEW_POD = 'review-pod';

    public const VIEW_TRANSPORT_REVENUE = 'view-transport-revenue';

    public const VIEW_TRANSPORT_COSTS = 'view-transport-costs';

    public const VIEW_TRANSPORT_PROFITABILITY = 'view-transport-profitability';

    public const VIEW_TRANSPORT_TRACKING = 'view-transport-tracking';

    public const MANAGE_TRANSPORT_TRACKING = 'manage-transport-tracking';

    /** Host abilities the module's own abilities hang off. */
    public const HOST_SUPPORTING_DEPENDENCIES = [
        'view-item',
        'view-tax-type',
        'view-customer',
        'view-custom-field',
        'view-all-notes',
    ];
}
