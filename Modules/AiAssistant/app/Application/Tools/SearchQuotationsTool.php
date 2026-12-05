<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;

final class SearchQuotationsTool extends AiTool
{
    private const DEFAULT_LIMIT = 10;

    private const MAX_LIMIT = 50;

    public function __construct(private readonly SalesDocumentReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'search_quotations';
    }

    public function description(): string
    {
        return 'Search transport quotations by quotation number, subject, reference, status, or customer ID. Returns quotation numbers, subjects, validity days, dates, statuses, and totals.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string', 'description' => 'Optional search against quotation number, reference, or subject.'],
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
            'quotations' => $this->reader->searchEstimates(
                $companyId,
                true,
                empty($arguments['query']) ? null : (string) $arguments['query'],
                empty($arguments['status']) ? null : (string) $arguments['status'],
                empty($arguments['customer_id']) ? null : (int) $arguments['customer_id'],
                $limit,
            ),
        ];
    }
}
