<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Contracts;

/**
 * Host-owned, read-only access to the optional HisabKitabb Transport domain.
 * All monetary values are minor-unit integers; AI tools present them explicitly.
 */
interface TransportDataReader
{
    public function dispatchBoard(int $companyId, array $filters): array;

    public function searchTrips(int $companyId, array $filters): array;

    public function findTrip(int $companyId, string $tripNumber): ?array;

    public function lrJourney(int $companyId, string $lrNumber): ?array;

    public function tripFinance(int $companyId, string $tripNumber): ?array;

    public function tripTracking(int $companyId, string $tripNumber, array $filters): ?array;
}
