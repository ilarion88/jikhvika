<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class TooManyRequestsException extends RuntimeException
{
    /**
     * @param int $retryAfter - seconds until the client may try again (sent as Retry-After)
     */
    public function __construct(
        string $message = "Too many requests",
        public int $retryAfter = 60,
    ) {
        parent::__construct($message, 429);
    }
}
