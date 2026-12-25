<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyData\MoneyPresenter;
use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;

final class ListOverdueInvoiceReceiptsTool extends AiTool
{
    public function __construct(
        private readonly SalesDocumentReader $reader,
        private readonly MoneyPresenter $money,
    ) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'list_overdue_invoice_receipts';
    }

    public function description(): string
    {
        return 'List overdue customer Invoice Receipts (unpaid or partially paid past due date), ordered oldest due date first.';
    }

    public function parameterSchema(): array
    {
        return ['type' => 'object', 'properties' => (object) [], 'required' => []];
    }

    public function requiredAbility(): ?array
    {
        return ['lr-receipts:view-transport-revenue', null];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $receipts = $this->reader->overdueInvoiceReceipts($companyId, 100);
        $totalMinor = 0;

        foreach ($receipts as $row) {
            if (isset($row['due_amount']['amount'])) {
                $totalMinor += (int) round(((float) $row['due_amount']['amount']) * 100);
            }
        }

        return [
            'count' => count($receipts),
            'total_outstanding' => $this->money->ofCompany($companyId, $totalMinor),
            'invoice_receipts' => $receipts,
        ];
    }
}
