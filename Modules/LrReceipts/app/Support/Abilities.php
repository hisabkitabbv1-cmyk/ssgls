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

    public const VIEW_RECEIPTS = 'view-receipts';

    public const CREATE_RECEIPTS = 'create-receipts';

    public const EDIT_RECEIPTS = 'edit-receipts';

    public const DELETE_RECEIPTS = 'delete-receipts';

    public const MANAGE_PARTY_PROFILES = 'manage-party-profiles';

    public const VIEW_DISPATCH_BOARD = 'view-dispatch-board';

    public const MANAGE_DISPATCH = 'manage-dispatch';

    /** Host abilities the module's own abilities hang off. */
    public const HOST_VIEW_INVOICE = 'view-invoice';

    public const HOST_CREATE_INVOICE = 'create-invoice';

    public const HOST_EDIT_INVOICE = 'edit-invoice';
}
