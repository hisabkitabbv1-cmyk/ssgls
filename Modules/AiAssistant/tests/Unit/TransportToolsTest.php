<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Tests\Unit;

use InvoiceShelf\Modules\Contracts\Host\ModuleAuthorization;
use Modules\AiAssistant\Application\AiToolRegistry;
use Modules\AiAssistant\Application\CompanyData\MoneyPresenter;
use Modules\AiAssistant\Application\Tools\GetTripFinanceTool;
use Modules\AiAssistant\Application\Tools\SearchTripsTool;
use Modules\AiAssistant\Contracts\TransportDataReader;
use PHPUnit\Framework\TestCase;

final class TransportToolsTest extends TestCase
{
    public function test_trip_search_validates_dates_and_forwards_bounded_filters(): void
    {
        $reader = new RecordingTransportReader;
        $tool = new SearchTripsTool($reader);
        self::assertSame(['lr-receipts:view-dispatch-board', null], $tool->requiredAbility());
        self::assertSame('invalid_period', $tool->execute(['from' => '2027-02-01', 'to' => '2027-01-01'], 1, 7)['error']);
        $result = $tool->execute(['query' => 'TRIP-1', 'status' => 'DISPATCHED', 'from' => '2027-01-01', 'to' => '2027-01-31', 'limit' => 99], 1, 7);
        self::assertSame(50, $result['filters']['limit']);
        self::assertSame('DISPATCHED', $result['filters']['status']);
        self::assertSame('2027-01-01', $result['filters']['from']);
    }

    public function test_finance_uses_any_of_permissions_and_filters_each_section(): void
    {
        $reader = new RecordingTransportReader;
        $authorization = new FixtureAuthorization(['lr-receipts:view-transport-costs']);
        $tool = new GetTripFinanceTool($reader, new MoneyPresenter, $authorization);
        $registry = new AiToolRegistry($authorization, [$tool]);
        self::assertCount(1, $registry->schemas(7, 1));

        $result = $registry->execute('get_trip_finance', ['trip_number' => 'TRIP-1'], 1, 7);
        self::assertSame('99000.00', $result['supplier']['net_amount_payable']['amount']);
        self::assertSame([], $result['invoice_receipts']);
        self::assertNull($result['profit_loss']);

        $denied = new AiToolRegistry(new FixtureAuthorization([]), [$tool]);
        self::assertSame([], $denied->schemas(7, 1));
        self::assertSame('unauthorized', $denied->execute('get_trip_finance', ['trip_number' => 'TRIP-1'], 1, 7)['error']);
    }

    public function test_finance_preserves_null_profit_before_cash_receipt(): void
    {
        $tool = new GetTripFinanceTool(
            new RecordingTransportReader,
            new MoneyPresenter,
            new FixtureAuthorization(['lr-receipts:view-transport-revenue', 'lr-receipts:view-transport-profitability']),
        );
        $result = $tool->execute(['trip_number' => 'TRIP-1'], 1, 7);
        self::assertSame('0.00', $result['profit_loss']['payment_received']['amount']);
        self::assertNull($result['profit_loss']['contribution']);
        self::assertTrue($result['profit_loss']['awaiting_customer_payment']);
        self::assertSame('44,100.00', $result['customer_payments'][0]['tds_amount']['amount']);
    }
}

final class FixtureAuthorization implements ModuleAuthorization
{
    public function __construct(private readonly array $allowed) {}

    public function allows(int $userId, int $companyId, string $ability, ?string $resource = null): bool
    {
        return in_array($ability, $this->allowed, true);
    }
}

final class RecordingTransportReader implements TransportDataReader
{
    public function dispatchBoard(int $companyId, array $filters): array
    {
        return ['cards' => [], 'filters' => $filters];
    }

    public function searchTrips(int $companyId, array $filters): array
    {
        return ['filters' => $filters, 'trips' => []];
    }

    public function findTrip(int $companyId, string $tripNumber): ?array
    {
        return ['trip_number' => $tripNumber, 'stops' => []];
    }

    public function lrJourney(int $companyId, string $lrNumber): ?array
    {
        return ['lr' => ['number' => $lrNumber], 'journey_legs' => []];
    }

    public function tripFinance(int $companyId, string $tripNumber): ?array
    {
        return [
            'trip_number' => $tripNumber,
            'trip_status' => 'DISPATCHED',
            'supplier' => ['lorry_receipt_id' => 2, 'lorry_receipt_number' => 'LR-2', 'vehicle_number' => 'KA01', 'lorry_hire' => 9900000, 'advance_paid' => 0, 'total' => 9900000, 'balance_due' => 9900000],
            'invoice_receipts' => [['id' => 3, 'invoice_number' => 'IR-3', 'customer' => 'Customer', 'total_amount' => 1000000]],
            'lr_invoice_lines' => [],
            'customer_payments' => [['payment_number' => 'PAY-1', 'payment_date' => '2027-01-01', 'invoice_number' => 'IR-3', 'amount' => 0, 'tds_amount' => 4410000, 'other_deduction_amount' => 0, 'total_settled' => 4410000]],
            'profit_loss' => ['payment_received' => 0, 'lorry_charges' => 9900000, 'contribution' => null, 'unbilled_lr_count' => 0],
        ];
    }

    public function tripTracking(int $companyId, string $tripNumber, array $filters): ?array
    {
        return ['number' => $tripNumber, 'status' => 'UNTRACKED', 'position' => null];
    }
}
