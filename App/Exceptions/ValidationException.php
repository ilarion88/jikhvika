<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class ValidationException extends Exception
{
    public function __construct(
        public array $errors = [],
        string $message = "Validation failed"
    ) {
        parent::__construct($message, 422);
    }
}
