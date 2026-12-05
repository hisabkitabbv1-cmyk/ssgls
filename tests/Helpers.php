<?php

namespace Tests;
use App\Platform\Modules\Models\Module;


/**
 * A basic assert example.
 */
function assertExample(): void
{
    test()->assertTrue(true);
}

// HisabKitab feature — enable the LrReceipts module for a test run.
//
// Module enablement is database state (the `modules` table), and a feature
// test runs on a fresh in-memory database, so the module's routes are only
// registered once its row exists. Every suite that hits a module route calls
// this in its beforeEach.
function enableLrReceiptsModule(): void
{
    Module::query()->firstOrCreate(
        ['name' => 'LrReceipts'],
        ['version' => '0.1.0', 'installed' => true, 'enabled' => true],
    );
}
