<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyModeResolver;
use Modules\AiAssistant\Application\Tools\Concerns\BuildsTransportFilters;
use Modules\AiAssistant\Contracts\TransportDataReader;

final class SearchTripsTool extends AiTool
{
    use BuildsTransportFilters;

    public function __construct(private readonly TransportDataReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'search_trips';
    }

    public function description(): string
    {
        return 'Search operational Trips by Trip number, vehicle, driver, origin, status, or planned dispatch date range; returns total matches, empty Trips, manifest counts, and Lorry Receipt document presence without financial amounts.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string', 'description' => 'Trip number, vehicle registration, driver name, or origin.'],
                'status' => ['type' => 'string', 'enum' => ['PLANNED', 'DISPATCHED', 'COMPLETED', 'CANCELLED']],
                'from' => ['type' => 'string', 'description' => 'Planned dispatch start date in YYYY-MM-DD format; use with to.'],
                'to' => ['type' => 'string', 'description' => 'Planned dispatch end date in YYYY-MM-DD format; use with from.'],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50],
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

        return $this->reader->searchTrips($companyId, [
            'query' => empty($arguments['query']) ? null : (string) $arguments['query'],
            'status' => empty($arguments['status']) ? null : (string) $arguments['status'],
            'limit' => $this->boundedLimit($arguments, 10, 50),
            ...$this->dateFilters($arguments),
        ]);
    }
}
