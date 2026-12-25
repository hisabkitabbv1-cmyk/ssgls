<?php

namespace Modules\LrReceipts\Infrastructure\Traccar;

use RuntimeException;

class TraccarException extends RuntimeException
{
    public function __construct(string $message, private readonly int $httpStatus = 502, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }
}
