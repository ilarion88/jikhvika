<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Something outside our control failed (e.g. the SMS provider). Answered with 503 and this
 * message, which is shown to the visitor, so it must be a safe, translated text.
 */
class ServiceUnavailableException extends RuntimeException
{
}
