<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use InvoiceShelf\Modules\Contracts\Host\ModuleAuthorization;
use Modules\AiAssistant\Application\CompanyData\MoneyPresenter;
use Modules\AiAssistant\Application\CompanyModeResolver;
use Modules\AiAssistant\Contracts\TransportDataReader;

final class GetTripFinanceTool extends AiTool
{
    private const REVENUE = 'lr-receipts:view-transport-revenue';

    private const COSTS = 'lr-receipts:view-transport-costs';

    private const PROFIT = 'lr-receipts:view-transport-profitability';

    public function __construct(
        private readonly TransportDataReader $reader,
        private readonly MoneyPresenter $money,
        private readonly ModuleAuthorization $authorization,
    ) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'get_trip_finance';
    }

    public function description(): string
    {
        return 'Read permission-filtered Trip finance by trip_number using Trip-scoped Invoice Receipt lines, actual bank/cash customer allocations, supplier Net Amount Payable, and cash-only P&L; TDS/other deductions are separate and P&L is null before the first cash receipt.';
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
        return null;
    }

    public function requiredAnyOfAbilities(): array
    {
        return [[self::REVENUE, null], [self::COSTS, null], [self::PROFIT, null]];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $canRevenue = $this->allows($userId, $companyId, self::REVENUE);
        $canCosts = $this->allows($userId, $companyId, self::COSTS);
        $canProfit = $this->allows($userId, $companyId, self::PROFIT);
        if (! $canRevenue && ! $canCosts && ! $canProfit) {
            return ['error' => 'unauthorized', 'message' => 'You do not have permission to access Trip finance.'];
        }
        $finance = $this->reader->tripFinance($companyId, trim((string) ($arguments['trip_number'] ?? '')));
        if ($finance === null) {
            return ['error' => 'trip_not_found'];
        }

        return [
            'trip_number' => $finance['trip_number'],
            'trip_status' => $finance['trip_status'],
            'permissions' => ['revenue' => $canRevenue, 'supplier' => $canCosts, 'profit_loss' => $canProfit],
            'supplier' => $canCosts ? $this->supplier($companyId, $finance['supplier']) : null,
            'invoice_receipts' => $canRevenue ? $this->invoiceReceipts($companyId, $finance['invoice_receipts']) : [],
            'lr_invoice_lines' => $canRevenue ? $this->lrLines($companyId, $finance['lr_invoice_lines']) : [],
            'customer_payments' => $canRevenue ? $this->payments($companyId, $finance['customer_payments']) : [],
            'profit_loss' => $canProfit ? $this->profitLoss($companyId, $finance['profit_loss']) : null,
        ];
    }

    private function allows(int $userId, int $companyId, string $ability): bool
    {
        return $this->authorization->allows($userId, $companyId, $ability);
    }

    private function supplier(int $companyId, ?array $supplier): ?array
    {
        if ($supplier === null) {
            return null;
        }

        return [
            'lorry_receipt_id' => $supplier['lorry_receipt_id'],
            'lorry_receipt_number' => $supplier['lorry_receipt_number'],
            'vehicle_number' => $supplier['vehicle_number'],
            'lorry_hire' => $this->money->ofCompany($companyId, $supplier['lorry_hire']),
            'advance_paid' => $this->money->ofCompany($companyId, $supplier['advance_paid']),
            'net_amount_payable' => $this->money->ofCompany($companyId, $supplier['total']),
            'balance_due' => $this->money->ofCompany($companyId, $supplier['balance_due']),
        ];
    }

    private function invoiceReceipts(int $companyId, array $receipts): array
    {
        return array_map(fn (array $row): array => [
            'id' => $row['id'],
            'invoice_number' => $row['invoice_number'],
            'customer' => $row['customer'],
            'trip_scoped_total' => $this->money->ofCompany($companyId, $row['total_amount']),
        ], $receipts);
    }

    private function lrLines(int $companyId, array $lines): array
    {
        return array_map(fn (array $row): array => [
            'lr_id' => $row['lr_id'],
            'invoice_id' => $row['invoice_id'],
            'invoice_number' => $row['invoice_number'],
            'customer' => $row['customer'],
            'line_total' => $this->money->ofCompany($companyId, $row['total_amount']),
            'invoice_status' => $row['status'],
            'whole_invoice_due_amount' => $this->money->ofCompany($companyId, $row['due_amount']),
            'shared_invoice' => $row['shared_invoice'],
        ], $lines);
    }

    private function payments(int $companyId, array $payments): array
    {
        return array_map(fn (array $row): array => [
            'payment_number' => $row['payment_number'],
            'payment_date' => $row['payment_date'],
            'invoice_number' => $row['invoice_number'],
            'cash_received' => $this->money->ofCompany($companyId, $row['amount']),
            'tds_amount' => $this->money->ofCompany($companyId, $row['tds_amount']),
            'other_deduction_amount' => $this->money->ofCompany($companyId, $row['other_deduction_amount']),
            'total_settled' => $this->money->ofCompany($companyId, $row['total_settled']),
        ], $payments);
    }

    private function profitLoss(int $companyId, array $profit): array
    {
        return [
            'payment_received' => $this->money->ofCompany($companyId, $profit['payment_received']),
            'supplier_net_amount_payable' => $this->money->ofCompany($companyId, $profit['lorry_charges']),
            'contribution' => $profit['contribution'] === null ? null : $this->money->ofCompany($companyId, $profit['contribution']),
            'awaiting_customer_payment' => $profit['contribution'] === null,
            'unbilled_lr_count' => $profit['unbilled_lr_count'],
            'formula' => 'Actual bank/cash Payment Received minus supplier Net Amount Payable; TDS and other deductions are excluded.',
        ];
    }
}
