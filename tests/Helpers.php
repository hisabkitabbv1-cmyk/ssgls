<?php

namespace Tests;

use App\Platform\Modules\Models\Module;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Database\Eloquent\Model;
use Modules\LrReceipts\Providers\LrReceiptsServiceProvider;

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
    Module::query()->updateOrCreate(
        ['name' => 'LrReceipts'],
        ['version' => '0.1.0', 'installed' => true, 'enabled' => true],
    );

    app()->forgetInstance(ModuleSwitch::CACHE_KEY);
    app()->register(LrReceiptsServiceProvider::class);
}

/**
 * Install the module schema even when another test left its migration log
 * ahead of the tables. Every module migration is deliberately idempotent.
 */
function migrateLrReceiptsSchema(): void
{
    foreach (glob(base_path('Modules/LrReceipts/database/migrations/*.php')) ?: [] as $migrationFile) {
        $migration = require $migrationFile;
        $migration->up();
    }

    // Laravel caches guardable columns statically per model, across test apps.
    // Drop that cache after adding module columns or a previous vanilla test
    // makes every tr_* attribute look unguardable and silently discards it.
    $guardableColumns = new \ReflectionProperty(Model::class, 'guardableColumns');
    $guardableColumns->setAccessible(true);
    $guardableColumns->setValue(null, []);
}
