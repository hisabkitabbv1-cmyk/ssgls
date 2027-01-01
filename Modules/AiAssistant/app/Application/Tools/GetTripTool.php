<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyModeResolver;
use Modules\AiAssistant\Contracts\TransportDataReader;

final class GetTripTool extends AiTool
{
    public function __construct(private readonly TransportDataReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'get_trip';
    }

    public function description(): string
    {
        return 'Fetch one operational Trip by trip_number, including vehicle and driver snapshots, ordered stops, complete manifest, journey-leg states, Trip-specific LR snapshots, delivery outcomes, POD, and exception reasons without financial amounts.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['trip_number' => ['type' => 'string', 'description' => 'Exact operational Trip number.']],
            'required' => ['trip_number'],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['lr-receipts:view-dispatch-board', null];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $trip = $this->reader->findTrip($companyId, trim((string) ($arguments['trip_number'] ?? '')));

        return $trip === null ? ['error' => 'trip_not_found'] : ['trip' => $trip];
    }
}
