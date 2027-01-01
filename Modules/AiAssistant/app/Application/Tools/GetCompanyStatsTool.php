<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use InvoiceShelf\Modules\Contracts\Host\CompanyDataReader;
use InvoiceShelf\Modules\Contracts\Host\ModuleAuthorization;
use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;
use Modules\AiAssistant\Application\Tools\Concerns\FormatsToolMoney;
use Modules\AiAssistant\Application\Tools\Concerns\ResolvesPeriod;

final class GetCompanyStatsTool extends AiTool
{
    use FormatsToolMoney;
    use ResolvesPeriod;

    private const PERIODS = ['today', 'this_week', 'this_month', 'last_month', 'this_quarter', 'this_year', 'last_year'];

    public function __construct(
        private readonly CompanyDataReader $data,
        private readonly ?SalesDocumentReader $salesReader = null,
        private readonly ?CompanyModeResolver $modeResolver = null,
        private readonly ?ModuleAuthorization $authorization = null,
    ) {}

    public function name(): string
    {
        return 'get_company_stats';
    }

    public function description(): string
    {
        return "Aggregate stats for the current company over a named time period: billed sales/receipts, payments, and expenses (plus LR/lorry/quotation counts in Transport mode). Use this for 'how much did we earn/spend' questions.";
    }

    public function parameterSchema(): array
    {
        return ['type' => 'object', 'properties' => ['period' => ['type' => 'string', 'enum' => self::PERIODS, 'description' => 'Named time window.']], 'required' => ['period']];
    }

    public function requiredAbility(): ?array
    {
        return ['dashboard', null];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $period = (string) ($arguments['period'] ?? 'this_month');
        if (! in_array($period, self::PERIODS, true)) {
            return ['error' => 'invalid_period', 'valid' => self::PERIODS];
        }

        [$start, $end] = $this->rangeFor($period);
        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        $isTransport = $this->modeResolver?->isTransport($companyId) ?? false;
        if ($isTransport && $this->salesReader !== null) {
            $stats = $this->salesReader->transportStats($companyId, $startStr, $endStr);
            if ($this->authorization !== null) {
                if (! $this->authorization->allows($userId, $companyId, 'lr-receipts:view-transport-revenue')) {
                    unset($stats['invoice_receipts']['total'], $stats['invoice_receipts']['outstanding'], $stats['payments_received']['total']);
                }
                if (! $this->authorization->allows($userId, $companyId, 'lr-receipts:view-transport-costs')) {
                    unset($stats['lorry_receipts']['total_hire']);
                }
            }

            return [
                'mode' => CompanyModeResolver::MODE_TRANSPORT,
                'period' => $period,
                'start' => $startStr,
                'end' => $endStr,
                ...$stats,
            ];
        }

        $stats = $this->data->companyStats($companyId, $startStr, $endStr);
        foreach (['invoices', 'payments', 'expenses'] as $bucket) {
            if (isset($stats[$bucket]['total']) && ! is_array($stats[$bucket]['total'])) {
                $stats[$bucket]['total'] = $this->moneyValue($companyId, $stats[$bucket]['total']);
            }
        }

        return ['period' => $period, 'start' => $startStr, 'end' => $endStr, ...$stats];
    }
}
