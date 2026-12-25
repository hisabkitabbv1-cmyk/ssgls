<?php

// HisabKitab feature

namespace App\Support\Modules;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Nwidart\Modules\Facades\Module;
use Throwable;

/**
 * The single runtime switch for HisabKitab behavior.
 *
 * Every piece of HisabKitab logic that lives inside a host file — money rules,
 * reporting slices, document types — asks this switch before it runs. With the
 * owning module off, the host files fall back to the vanilla upstream path, so
 * disabling a module degrades the install to plain InvoiceShelf instead of a
 * half-working hybrid.
 *
 * The state is per company: the module must be installed and enabled globally
 * (the same registry row and json fallback nwidart used to boot its provider),
 * and the company must not have opted out. The opt-out is a company setting
 * named `module_{snake-case-name}` with the value `NO`. A company can therefore
 * run plain InvoiceShelf — HisabKitab branding and all — while its sibling
 * company on the same install uses the receipts suite. Where no company is
 * known (login, console, before setup) the global state answers.
 *
 * The cache is an application container instance, so it lives exactly one
 * request — and one test — never longer.
 */
class ModuleSwitch
{
    /** The container key of the per-request resolution cache. */
    public const CACHE_KEY = 'modules.switch.cache';

    /** The company-setting key prefix of the per-company opt-out. */
    public const SETTING_PREFIX = 'module_';

    /** The module behind the receipt suite: LR receipts, lorry receipts, invoice receipts, dispatch board. */
    public const LR_RECEIPTS = 'LrReceipts';

    public static function on(string $name, mixed $companyId = null): bool
    {
        $companyId ??= self::currentCompanyId();

        $key = $name.':'.($companyId ?? 'global');

        /** @var array<string, bool> $cache */
        $cache = app()->bound(self::CACHE_KEY) ? app(self::CACHE_KEY) : [];

        if (! array_key_exists($key, $cache)) {
            $cache[$key] = self::resolve($name, $companyId);
            app()->instance(self::CACHE_KEY, $cache);
        }

        return $cache[$key];
    }

    /** Whether the receipt suite (LR receipts and friends) is on. */
    public static function lrReceipts(): bool
    {
        return self::on(self::LR_RECEIPTS);
    }

    /**
     * Whether the module behind a registry slug (for example
     * `lr-receipts.dispatch-board`) is on, for menu filtering.
     */
    public static function slugOn(string $slug, mixed $companyId = null): bool
    {
        return self::on(Str::studly(Str::before($slug, '.')), $companyId);
    }

    private static function resolve(string $name, mixed $companyId): bool
    {
        // Installed and enabled globally — the state nwidart booted the
        // module's provider from. A module that is not running cannot be
        // switched on per company.
        if (! self::globalState($name)) {
            return false;
        }

        // The per-company opt-out: a company setting `module_{name}` = `NO`
        // turns the module's behavior off for that company alone.
        if ($companyId !== null) {
            try {
                if (Schema::hasTable('company_settings')
                    && DB::table('company_settings')
                        ->where('option', self::SETTING_PREFIX.Str::snake($name))
                        ->where('company_id', $companyId)
                        ->value('value') === 'NO') {
                    return false;
                }
            } catch (Throwable) {
                // An unreadable settings table keeps the module on: the
                // opt-out is a preference, never a hard dependency.
            }
        }

        return true;
    }

    private static function globalState(string $name): bool
    {
        try {
            if (Schema::hasTable('modules')) {
                $row = DB::table('modules')->where('name', $name)->first();

                return $row !== null && (bool) $row->enabled;
            }
        } catch (Throwable) {
            // The database is not reachable (bootstrap, console before setup):
            // fall through to the file activator, which nwidart also reads.
        }

        return Module::hasStatus($name, true);
    }

    private static function currentCompanyId(): mixed
    {
        $companyId = request()?->header('company');

        return $companyId !== null && $companyId !== '' ? $companyId : null;
    }
}
