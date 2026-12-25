<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;

final class SearchInvoiceReceiptsTool extends AiTool
{
    private const DEFAULT_LIMIT = 10;

    private const MAX_LIMIT = 50;

    public function __construct(private readonly SalesDocumentReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'search_invoice_receipts';
    }

    public function description(): string
    {
        return 'Search customer Invoice Receipts (transport billing bills) by number, truck number, status, or customer ID.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string', 'description' => 'Optional search against invoice number, reference, or truck number.'],
                'status' => ['type' => 'string', 'enum' => ['DRAFT', 'SENT', 'VIEWED', 'COMPLETED', 'UNPAID', 'PARTIALLY_PAID', 'PAID', 'OVERDUE']],
                'customer_id' => ['type' => 'integer', 'description' => 'Optional customer ID filter.'],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_LIMIT],
            ],
            'required' => [],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['lr-receipts:view-transport-revenue', null];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $limit = min(max((int) ($arguments['limit'] ?? self::DEFAULT_LIMIT), 1), self::MAX_LIMIT);

        return [
            'invoice_receipts' => $this->reader->searchInvoiceReceipts(
                $companyId,
                empty($arguments['query']) ? null : (string) $arguments['query'],
                empty($arguments['status']) ? null : (string) $arguments['status'],
                empty($arguments['customer_id']) ? null : (int) $arguments['customer_id'],
                $limit,
            ),
        ];
    }
}
