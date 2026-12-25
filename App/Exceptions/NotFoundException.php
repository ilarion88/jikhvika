<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class NotFoundException extends RuntimeException
{
    public function __construct(
        string $message = "Resource not found",
        public ?array $errors = null
    ) {
        parent::__construct($message, 404);
    }
}
