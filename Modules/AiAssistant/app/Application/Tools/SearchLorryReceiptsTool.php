<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;

final class SearchLorryReceiptsTool extends AiTool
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
        return 'search_lorry_receipts';
    }

    public function description(): string
    {
        return 'Search Lorry Receipts (challans / lorry hire records) by challan number, lorry/truck number, owner, driver, broker, route, or payment status.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string', 'description' => 'Search challan number, lorry number, owner, driver, broker, or route.'],
                'status' => ['type' => 'string', 'enum' => ['UNPAID', 'PARTIALLY_PAID', 'PAID']],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_LIMIT],
            ],
            'required' => [],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['lr-receipts:view-transport-costs', null];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $limit = min(max((int) ($arguments['limit'] ?? self::DEFAULT_LIMIT), 1), self::MAX_LIMIT);

        return [
            'lorry_receipts' => $this->reader->searchLorryReceipts(
                $companyId,
                empty($arguments['query']) ? null : (string) $arguments['query'],
                empty($arguments['status']) ? null : (string) $arguments['status'],
                $limit,
            ),
        ];
    }
}
