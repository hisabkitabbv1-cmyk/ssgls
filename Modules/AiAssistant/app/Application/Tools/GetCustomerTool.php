<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use InvoiceShelf\Modules\Contracts\Host\CompanyDataReader;
use Modules\AiAssistant\Application\Tools\Concerns\FormatsToolMoney;

final class GetCustomerTool extends AiTool
{
    use FormatsToolMoney;

    public function __construct(private readonly CompanyDataReader $data) {}

    public function name(): string
    {
        return 'get_customer';
    }

    public function description(): string
    {
        return 'Fetch full details for a single customer by ID, including contact info, billing/shipping address, and aggregate totals (document count, outstanding balance).';
    }

    public function parameterSchema(): array
    {
        return ['type' => 'object', 'properties' => ['customer_id' => ['type' => 'integer', 'description' => 'The customer ID.']], 'required' => ['customer_id']];
    }

    public function requiredAbility(): ?array
    {
        return ['view-customer', 'customer'];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $customer = $this->data->findCustomer($companyId, (int) ($arguments['customer_id'] ?? 0));
        if ($customer === null) {
            return ['error' => 'customer_not_found'];
        }

        if (isset($customer['totals']['outstanding_amount']) && ! is_array($customer['totals']['outstanding_amount'])) {
            $customer['totals']['outstanding_amount'] = $this->moneyValue($companyId, $customer['totals']['outstanding_amount']);
        }

        return ['customer' => $customer];
    }
}
