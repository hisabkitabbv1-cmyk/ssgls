<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application;

use App\Support\Modules\ModuleSwitch;

/**
 * Resolves whether a company runs on HisabKitabb Transport or HisabKitabb Invoice.
 */
final class CompanyModeResolver
{
    public const MODE_INVOICE = 'invoice';

    public const MODE_TRANSPORT = 'transport';

    public function isTransport(int $companyId): bool
    {
        if (! class_exists(ModuleSwitch::class)) {
            return false;
        }

        return ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, $companyId);
    }

    public function modeFor(int $companyId): string
    {
        return $this->isTransport($companyId) ? self::MODE_TRANSPORT : self::MODE_INVOICE;
    }
}
