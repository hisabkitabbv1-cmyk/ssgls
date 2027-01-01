<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools;

use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyModeResolver;

final class GetLrReceiptTool extends AiTool
{
    public function __construct(private readonly SalesDocumentReader $reader) {}

    public function modes(): array
    {
        return [CompanyModeResolver::MODE_TRANSPORT];
    }

    public function name(): string
    {
        return 'get_lr_receipt';
    }

    public function description(): string
    {
        return 'Fetch full details for a single LR Receipt (bilty) by lr_number, including consignor, consignee, route, goods/weight, independent POD and operational states, current Trip, complete journey legs, historical financial Lorry Challan links, and billed Invoice Receipts.';
    }

    public function parameterSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'lr_number' => ['type' => 'string', 'description' => 'The LR number (invoice_number) to look up.'],
            ],
            'required' => ['lr_number'],
        ];
    }

    public function requiredAbility(): ?array
    {
        return ['lr-receipts:view-transport-revenue', null];
    }

    public function execute(array $arguments, int $companyId, int $userId): mixed
    {
        $lr = $this->reader->findLrReceipt($companyId, (string) ($arguments['lr_number'] ?? ''));

        return $lr === null ? ['error' => 'lr_receipt_not_found'] : ['lr_receipt' => $lr];
    }
}
