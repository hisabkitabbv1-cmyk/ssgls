<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;

final class SearchLrReceiptsTool extends AiTool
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
        return 'search_lr_receipts';
    }

    public function description(): string
    {
        return 'Search LR Receipts (bilties) by LR number, consignor, consignee, route (from/to), truck number, e-way bill, customer ID, or dispatch stage.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string', 'description' => 'Search LR number, consignor, consignee, route, truck number, or e-way bill.'],
                'customer_id' => ['type' => 'integer', 'description' => 'Filter by consignor or consignee customer ID.'],
                'stage' => ['type' => 'string', 'enum' => ['BOOKED', 'IN_TRANSIT', 'DELIVERED', 'SETTLED']],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_LIMIT],
            ],
            'required' => [],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['lr-receipts:view-transport-revenue', null];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $limit = min(max((int) ($arguments['limit'] ?? self::DEFAULT_LIMIT), 1), self::MAX_LIMIT);

        return [
            'lr_receipts' => $this->reader->searchLrReceipts(
                $companyId,
                empty($arguments['query']) ? null : (string) $arguments['query'],
                empty($arguments['customer_id']) ? null : (int) $arguments['customer_id'],
                empty($arguments['stage']) ? null : (string) $arguments['stage'],
                $limit,
            ),
        ];
    }
}
