<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\CompanyData;

use Modules\AiAssistant\Contracts\TransportDataReader;

final class UnavailableTransportDataReader implements TransportDataReader
{
    public function dispatchBoard(int $companyId, array $filters): array
    {
        return $this->unavailable();
    }

    public function searchTrips(int $companyId, array $filters): array
    {
        return $this->unavailable();
    }

    public function findTrip(int $companyId, string $tripNumber): ?array
    {
        return null;
    }

    public function lrJourney(int $companyId, string $lrNumber): ?array
    {
        return null;
    }

    public function tripFinance(int $companyId, string $tripNumber): ?array
    {
        return null;
    }

    public function tripTracking(int $companyId, string $tripNumber, array $filters): ?array
    {
        return null;
    }

    private function unavailable(): array
    {
        return ['error' => 'transport_data_unavailable', 'message' => 'Transport data is not available in this installation.'];
    }
}
