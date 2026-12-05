<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;

final class GetDispatchBoardTool extends AiTool
{
    private const DEFAULT_LIMIT = 25;

    private const MAX_LIMIT = 50;

    public function __construct(private readonly SalesDocumentReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'get_dispatch_board';
    }

    public function description(): string
    {
        return 'Read the live LR Dispatch Board: stage counts (BOOKED, IN_TRANSIT, DELIVERED, SETTLED), attention alerts (pod_missing, invoice_overdue, owner_due, no_lorry, not_invoiced), and matching LR cards.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'stage' => ['type' => 'string', 'enum' => ['BOOKED', 'IN_TRANSIT', 'DELIVERED', 'SETTLED']],
                'attention_only' => ['type' => 'boolean', 'description' => 'Set true to return only cards flagged as needing attention.'],
                'query' => ['type' => 'string', 'description' => 'Optional search against LR number, route, consignor, consignee, or lorry number.'],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_LIMIT],
            ],
            'required' => [],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['lr-receipts:view-dispatch-board', null];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $limit = min(max((int) ($arguments['limit'] ?? self::DEFAULT_LIMIT), 1), self::MAX_LIMIT);

        return $this->reader->dispatchBoard(
            $companyId,
            empty($arguments['stage']) ? null : (string) $arguments['stage'],
            ! empty($arguments['attention_only']),
            empty($arguments['query']) ? null : (string) $arguments['query'],
            $limit,
        );
    }
}
