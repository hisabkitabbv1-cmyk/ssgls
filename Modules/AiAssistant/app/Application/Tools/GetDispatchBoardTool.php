<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyModeResolver;
use Modules\AiAssistant\Application\Tools\Concerns\BuildsTransportFilters;
use Modules\AiAssistant\Contracts\TransportDataReader;

final class GetDispatchBoardTool extends AiTool
{
    use BuildsTransportFilters;

    private const DEFAULT_LIMIT = 25;

    private const MAX_LIMIT = 50;

    public function __construct(private readonly TransportDataReader $reader) {}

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
        return 'Read the Trip-aware Dispatch Board using derived Board States (BOOKED, IN_TRANSIT, DELIVERED, SETTLED), current active Trip/leg, POD, billing, Lorry Receipt, tracking, follow-up, and current operational attention flags.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'stage' => ['type' => 'string', 'enum' => ['BOOKED', 'IN_TRANSIT', 'DELIVERED', 'SETTLED']],
                'attention_only' => ['type' => 'boolean', 'description' => 'Set true to return only cards flagged as needing attention.'],
                'query' => ['type' => 'string', 'description' => 'Optional search against LR number, route, consignor, or consignee.'],
                'vehicle' => ['type' => 'string', 'description' => 'Optional current Trip vehicle registration filter.'],
                'pod_status' => ['type' => 'string', 'enum' => ['MISSING', 'PENDING', 'APPROVED', 'REJECTED']],
                'from' => ['type' => 'string', 'description' => 'LR document start date in YYYY-MM-DD format; use with to.'],
                'to' => ['type' => 'string', 'description' => 'LR document end date in YYYY-MM-DD format; use with from.'],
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
        if ($error = $this->dateRangeError($arguments)) {
            return ['error' => 'invalid_period', 'message' => $error];
        }
        $limit = $this->boundedLimit($arguments, self::DEFAULT_LIMIT, self::MAX_LIMIT);

        return $this->reader->dispatchBoard(
            $companyId,
            [
                'stage' => empty($arguments['stage']) ? null : (string) $arguments['stage'],
                'attention_only' => ! empty($arguments['attention_only']),
                'query' => empty($arguments['query']) ? null : (string) $arguments['query'],
                'vehicle' => empty($arguments['vehicle']) ? null : (string) $arguments['vehicle'],
                'pod_status' => empty($arguments['pod_status']) ? null : (string) $arguments['pod_status'],
                'limit' => $limit,
                ...$this->dateFilters($arguments),
            ],
        );
    }
}
