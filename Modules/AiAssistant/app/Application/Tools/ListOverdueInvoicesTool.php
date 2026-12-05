<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use InvoiceShelf\Modules\Contracts\Host\CompanyDataReader;
use Modules\AiAssistant\Application\CompanyModeResolver;
use Modules\AiAssistant\Application\Tools\Concerns\FormatsToolMoney;

final class ListOverdueInvoicesTool extends AiTool
{
    use FormatsToolMoney;

    public function __construct(private readonly CompanyDataReader $data) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_INVOICE];
    }

    public function name(): string
    {
        return 'list_overdue_invoices';
    }

    public function description(): string
    {
        return 'List all invoices for the current company that are currently overdue (past their due date and unpaid or partially paid). Sorted by oldest-due-first.';
    }

    public function parameterSchema(): array
    {
        return ['type' => 'object', 'properties' => (object) [], 'required' => []];
    }

    public function requiredAbility(): ?array
    {
        return ['view-invoice', 'invoice'];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $invoices = $this->data->overdueInvoices($companyId, 100);
        $totalMinor = (float) array_sum(array_map(static fn (array $invoice): float => (float) ($invoice['due_amount'] ?? 0), $invoices));

        return [
            'count' => count($invoices),
            'total_outstanding' => $this->moneyValue($companyId, $totalMinor),
            'invoices' => $this->formatMoneyFieldsOnList($companyId, $invoices, ['total', 'due_amount']),
        ];
    }
}
