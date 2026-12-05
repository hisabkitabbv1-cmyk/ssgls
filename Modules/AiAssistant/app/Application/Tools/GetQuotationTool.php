<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;

final class GetQuotationTool extends AiTool
{
    public function __construct(private readonly SalesDocumentReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'get_quotation';
    }

    public function description(): string
    {
        return 'Fetch full details for a single transport quotation by quotation_number, including subject, validity, payment/delivery terms, rate-card routes/weights, and customer info.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'quotation_number' => ['type' => 'string', 'description' => 'The quotation number to look up (e.g. "QUO-000001" or "EST-000001").'],
            ],
            'required' => ['quotation_number'],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['view-estimate', 'estimate'];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $quotation = $this->reader->findEstimate($companyId, true, (string) ($arguments['quotation_number'] ?? ''));

        return $quotation === null ? ['error' => 'quotation_not_found'] : ['quotation' => $quotation];
    }
}
