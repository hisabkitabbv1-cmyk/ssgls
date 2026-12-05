<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use InvoiceShelf\Modules\Contracts\Host\CompanyDataReader;
use Modules\AiAssistant\Application\CompanyModeResolver;
use Modules\AiAssistant\Application\Tools\Concerns\FormatsToolMoney;

final class GetInvoiceTool extends AiTool
{
    use FormatsToolMoney;

    public function __construct(private readonly CompanyDataReader $data) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_INVOICE];
    }

    public function name(): string
    {
        return 'get_invoice';
    }

    public function description(): string
    {
        return 'Fetch full details for a single invoice by its invoice_number, including line items, taxes, totals, customer info, and dates. Use this after search_invoices when the user wants more detail on a specific invoice.';
    }

    public function parameterSchema(): array
    {
        return ['type' => 'object', 'properties' => ['invoice_number' => ['type' => 'string', 'description' => 'The invoice_number to look up (e.g. "INV-000001").']], 'required' => ['invoice_number']];
    }

    public function requiredAbility(): ?array
    {
        return ['view-invoice', 'invoice'];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $invoice = $this->data->findInvoice($companyId, (string) ($arguments['invoice_number'] ?? ''));

        if ($invoice === null) {
            return ['error' => 'invoice_not_found'];
        }

        foreach (['sub_total', 'tax', 'discount', 'total', 'due_amount'] as $field) {
            if (array_key_exists($field, $invoice) && $invoice[$field] !== null && ! is_array($invoice[$field])) {
                $invoice[$field] = $this->moneyValue($companyId, $invoice[$field]);
            }
        }

        if (isset($invoice['items']) && is_array($invoice['items'])) {
            $invoice['items'] = $this->formatMoneyFieldsOnList($companyId, $invoice['items'], ['price', 'total']);
        }

        if (isset($invoice['taxes']) && is_array($invoice['taxes'])) {
            $invoice['taxes'] = $this->formatMoneyFieldsOnList($companyId, $invoice['taxes'], ['amount']);
        }

        return ['invoice' => $invoice];
    }
}
