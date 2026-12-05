<?php

// HisabKitab feature

namespace Modules\LrReceipts\Http\Middleware;

use App\Support\Modules\ModuleSwitch;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The per-company gate on the module's HTTP surface.
 *
 * The module's routes are registered once for the whole install, but a company
 * may have opted out of the module (the `module_lr_receipts` company setting).
 * Its members get a plain 403 instead of a working endpoint, so one company's
 * switch really turns the feature off — not just its menu entry.
 */
class CompanyModuleEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! ModuleSwitch::lrReceipts()) {
            abort(403, 'The LrReceipts module is not enabled for this company.');
        }

        return $next($request);
    }
}
