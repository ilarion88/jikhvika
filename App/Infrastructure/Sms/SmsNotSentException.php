<?php

declare(strict_types=1);

namespace App\Infrastructure\Sms;

use RuntimeException;

/**
 * The SMS provider did not send the message (no balance, wrong key or brand, provider down, ...).
 * The message is for the log; visitors get a translated "could not send the code" instead.
 */
class SmsNotSentException extends RuntimeException
{
}
