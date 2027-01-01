<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyModeResolver;
use Modules\AiAssistant\Application\Tools\Concerns\BuildsTransportFilters;
use Modules\AiAssistant\Contracts\TransportDataReader;

final class GetTripTrackingTool extends AiTool
{
    use BuildsTransportFilters;

    public function __construct(private readonly TransportDataReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'get_trip_tracking';
    }

    public function description(): string
    {
        return 'Read customer-safe live GPS health and current position for one dispatched Trip by trip_number, optionally including bounded route history; never exposes Traccar credentials or setup identifiers and never treats GPS as delivery evidence.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'trip_number' => ['type' => 'string', 'description' => 'Exact operational Trip number.'],
                'include_history' => ['type' => 'boolean', 'description' => 'Include route history, limited by the host tracking configuration.'],
                'from' => ['type' => 'string', 'description' => 'Optional history start in YYYY-MM-DD format; use with to.'],
                'to' => ['type' => 'string', 'description' => 'Optional history end in YYYY-MM-DD format; use with from.'],
            ],
            'required' => ['trip_number'],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['lr-receipts:view-transport-tracking', null];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        if ($error = $this->dateRangeError($arguments)) {
            return ['error' => 'invalid_period', 'message' => $error];
        }
        $tracking = $this->reader->tripTracking($companyId, trim((string) ($arguments['trip_number'] ?? '')), [
            'include_history' => ! empty($arguments['include_history']),
            ...$this->dateFilters($arguments),
        ]);

        return $tracking === null ? ['error' => 'trip_not_found'] : ['tracking' => $tracking];
    }
}
