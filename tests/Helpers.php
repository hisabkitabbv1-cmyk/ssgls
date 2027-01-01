<?php

namespace Tests;

use App\Domains\Accounts\Application\CompanyService;
use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\User;
use App\Platform\Modules\Models\Module;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\Sanctum;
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

/**
 * A second company on the installation, with an owner who runs nothing else.
 *
 * @return array{0: Company, 1: User}
 */
function otherCompany(string $name = 'Other Company'): array
{
    $owner = User::factory()->create(['role' => 'user']);
    $company = app(CompanyService::class)->createFor($owner, ['name' => $name], 1);

    return [$company, $owner];
}

/**
 * Send the next requests as this user, acting in this company.
 */
function actingInCompany(User $user, Company $company): void
{
    Sanctum::actingAs($user, ['*']);
    test()->withHeaders(['company' => (string) $company->id]);
}
