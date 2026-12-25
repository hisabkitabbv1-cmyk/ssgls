<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;

final class GetInvoiceReceiptTool extends AiTool
{
    public function __construct(private readonly SalesDocumentReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'get_invoice_receipt';
    }

    public function description(): string
    {
        return 'Fetch full details for a customer Invoice Receipt by invoice_number, including billed consignment lines, routes, linked LR numbers, taxes, totals, and due balance.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'invoice_number' => ['type' => 'string', 'description' => 'The Invoice Receipt number to look up.'],
            ],
            'required' => ['invoice_number'],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['lr-receipts:view-transport-revenue', null];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $receipt = $this->reader->findInvoiceReceipt($companyId, (string) ($arguments['invoice_number'] ?? ''));

        return $receipt === null ? ['error' => 'invoice_receipt_not_found'] : ['invoice_receipt' => $receipt];
    }
}
