<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools\Concerns;

use Modules\AiAssistant\Application\CompanyData\MoneyPresenter;

/**
 * Normalizes minor-unit integers from CompanyDataReader into major-unit currency objects.
 */
trait FormatsToolMoney
{
    /**
     * @return array{amount: string, currency: string|null, formatted: string}
     */
    protected function moneyValue(int $companyId, mixed $minor, ?MoneyPresenter $presenter = null): array
    {
        $money = $presenter ?? $this->resolveMoneyPresenter();

        return $money->ofCompany($companyId, $minor);
    }

    protected function resolveMoneyPresenter(): MoneyPresenter
    {
        if (function_exists('app') && app()->bound(MoneyPresenter::class)) {
            return app(MoneyPresenter::class);
        }

        return new MoneyPresenter;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $fields
     * @return list<array<string, mixed>>
     */
    protected function formatMoneyFieldsOnList(int $companyId, array $rows, array $fields, ?MoneyPresenter $presenter = null): array
    {
        $money = $presenter ?? $this->resolveMoneyPresenter();

        return array_map(function (array $row) use ($companyId, $fields, $money): array {
            foreach ($fields as $field) {
                if (array_key_exists($field, $row) && $row[$field] !== null && ! is_array($row[$field])) {
                    $row[$field] = $money->ofCompany($companyId, $row[$field]);
                }
            }

            return $row;
        }, $rows);
    }
}
