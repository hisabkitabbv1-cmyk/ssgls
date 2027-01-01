<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyModeResolver;
use Modules\AiAssistant\Contracts\TransportDataReader;

final class GetLrJourneyTool extends AiTool
{
    public function __construct(private readonly TransportDataReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'get_lr_journey';
    }

    public function description(): string
    {
        return 'Trace one LR by exact lr_number through its current active Trip and every historical journey leg, including transfers, Trip-specific route snapshots, delivery events, exception reasons, operational state, and POD state.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['lr_number' => ['type' => 'string', 'description' => 'Exact LR Receipt number.']],
            'required' => ['lr_number'],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['lr-receipts:view-dispatch-board', null];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $journey = $this->reader->lrJourney($companyId, trim((string) ($arguments['lr_number'] ?? '')));

        return $journey === null ? ['error' => 'lr_receipt_not_found'] : ['journey' => $journey];
    }
}
