<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\CompanyData;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Money\Models\Currency;
use App\Platform\Mcp\Presenters\Money;
use Throwable;

/**
 * Formats minor-unit monetary values using the active company's currency.
 */
final class MoneyPresenter
{
    /** @var array<int, int|null> */
    private array $companyCurrencyIds = [];

    /**
     * @return array{amount: string, currency: string|null, formatted: string}
     */
    public function ofCompany(int $companyId, int|float|string|null $minor): array
    {
        $currencyId = $this->currencyIdForCompany($companyId);

        if ($currencyId === null) {
            $minorInt = (int) round((float) $minor);

            return [
                'amount' => Money::amount($minorInt),
                'currency' => null,
                'formatted' => Money::amount($minorInt),
            ];
        }

        return Money::of($minor, $currencyId);
    }

    public function format(int $companyId, int|float|string|null $minor): string
    {
        return $this->ofCompany($companyId, $minor)['formatted'];
    }

    /**
     * @return array{code: string|null, symbol: string|null}
     */
    public function currencyMeta(int $companyId): array
    {
        $currencyId = $this->currencyIdForCompany($companyId);

        if ($currencyId === null) {
            return ['code' => null, 'symbol' => null];
        }

        try {
            $currency = Currency::find($currencyId);

            return [
                'code' => $currency?->code,
                'symbol' => $currency?->symbol,
            ];
        } catch (Throwable) {
            return ['code' => null, 'symbol' => null];
        }
    }

    private function currencyIdForCompany(int $companyId): ?int
    {
        if (array_key_exists($companyId, $this->companyCurrencyIds)) {
            return $this->companyCurrencyIds[$companyId];
        }

        try {
            $setting = CompanySetting::getSetting('currency', $companyId);
            $id = $setting !== null && $setting !== ''
                ? (int) $setting
                : Currency::query()->value('id');

            return $this->companyCurrencyIds[$companyId] = $id ? (int) $id : null;
        } catch (Throwable) {
            return $this->companyCurrencyIds[$companyId] = null;
        }
    }
}
