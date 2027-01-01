<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Application\Tools\Concerns;

use DateTimeImmutable;

trait BuildsTransportFilters
{
    private function boundedLimit(array $arguments, int $default, int $maximum): int
    {
        return min(max((int) ($arguments['limit'] ?? $default), 1), $maximum);
    }

    private function dateRangeError(array $arguments): ?string
    {
        $from = $arguments['from'] ?? null;
        $to = $arguments['to'] ?? null;
        if ($from === null && $to === null) {
            return null;
        }
        if (! is_string($from) || ! is_string($to)) {
            return 'Both from and to dates are required together.';
        }
        $fromDate = DateTimeImmutable::createFromFormat('!Y-m-d', $from);
        $toDate = DateTimeImmutable::createFromFormat('!Y-m-d', $to);
        if ($fromDate === false || $toDate === false || $fromDate->format('Y-m-d') !== $from || $toDate->format('Y-m-d') !== $to) {
            return 'Dates must use YYYY-MM-DD format.';
        }
        if ($from > $to) {
            return 'The from date must be on or before the to date.';
        }
        if ($fromDate->diff($toDate)->y > 5) {
            return 'The date range cannot exceed five years.';
        }

        return null;
    }

    private function dateFilters(array $arguments): array
    {
        return array_filter([
            'from' => $arguments['from'] ?? null,
            'to' => $arguments['to'] ?? null,
        ], fn ($value): bool => $value !== null);
    }
}
