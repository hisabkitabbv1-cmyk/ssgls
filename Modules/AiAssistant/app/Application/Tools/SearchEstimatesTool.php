<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;

final class SearchEstimatesTool extends AiTool
{
    private const DEFAULT_LIMIT = 10;

    private const MAX_LIMIT = 50;

    public function __construct(private readonly SalesDocumentReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_INVOICE];
    }

    public function name(): string
    {
        return 'search_estimates';
    }

    public function description(): string
    {
        return 'Search estimates for the current company by estimate number, reference, status, or customer ID. Returns estimate numbers, customers, dates, expiry dates, statuses, and formatted totals.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string', 'description' => 'Optional search against estimate_number or reference_number.'],
                'status' => ['type' => 'string', 'enum' => ['DRAFT', 'SENT', 'VIEWED', 'EXPIRED', 'ACCEPTED', 'REJECTED']],
                'customer_id' => ['type' => 'integer', 'description' => 'Optional customer ID filter.'],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_LIMIT],
            ],
            'required' => [],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['view-estimate', 'estimate'];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $limit = min(max((int) ($arguments['limit'] ?? self::DEFAULT_LIMIT), 1), self::MAX_LIMIT);

        return [
            'estimates' => $this->reader->searchEstimates(
                $companyId,
                false,
                empty($arguments['query']) ? null : (string) $arguments['query'],
                empty($arguments['status']) ? null : (string) $arguments['status'],
                empty($arguments['customer_id']) ? null : (int) $arguments['customer_id'],
                $limit,
            ),
        ];
    }
}
