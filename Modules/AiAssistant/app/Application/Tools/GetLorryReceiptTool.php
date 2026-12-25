<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;

final class GetLorryReceiptTool extends AiTool
{
    public function __construct(private readonly SalesDocumentReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'get_lorry_receipt';
    }

    public function description(): string
    {
        return 'Fetch full details for a single Lorry Receipt (challan) by challan_number, including lorry/owner/driver/broker info, lorry hire, advance, deductions, linked LRs, and supplier bill balance.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'challan_number' => ['type' => 'string', 'description' => 'The challan / lorry receipt number (invoice_number) to look up.'],
            ],
            'required' => ['challan_number'],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['lr-receipts:view-transport-costs', null];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $lorry = $this->reader->findLorryReceipt($companyId, (string) ($arguments['challan_number'] ?? ''));

        return $lorry === null ? ['error' => 'lorry_receipt_not_found'] : ['lorry_receipt' => $lorry];
    }
}
