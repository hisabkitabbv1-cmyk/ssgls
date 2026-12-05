<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;

final class GetEstimateTool extends AiTool
{
    public function __construct(private readonly SalesDocumentReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_INVOICE];
    }

    public function name(): string
    {
        return 'get_estimate';
    }

    public function description(): string
    {
        return 'Fetch full details for a single estimate by its estimate_number, including items, taxes, totals, customer info, and expiry date.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'estimate_number' => ['type' => 'string', 'description' => 'The estimate_number to look up (e.g. "EST-000001").'],
            ],
            'required' => ['estimate_number'],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['view-estimate', 'estimate'];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $estimate = $this->reader->findEstimate($companyId, false, (string) ($arguments['estimate_number'] ?? ''));

        return $estimate === null ? ['error' => 'estimate_not_found'] : ['estimate' => $estimate];
    }
}
