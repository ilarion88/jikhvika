<?php

declare(strict_types=1);

namespace App\Infrastructure\Sms;

/**
 * The provider refused because codes were sent to this number too often (uBill OTP protection).
 */
class SmsRateLimitedException extends SmsNotSentException
{
    /**
     * @param int $retryAfter - seconds until a new code can be sent
     */
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct("SMS provider cooldown: retry after {$retryAfter} s");
    }
}
