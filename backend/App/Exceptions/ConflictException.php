<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class ConflictException extends RuntimeException
{
    public function __construct(
        string $message = "Conflict occurred",
        public ?array $errors = null
    ) {
        parent::__construct($message, 409);
    }
}
