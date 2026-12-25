<?php

declare(strict_types=1);

namespace App\Infrastructure\Sms;

use Psr\Log\LoggerInterface;

/**
 * Development only (SMS_DRIVER=log): writes the message, including the login code, to
 * storage/logs instead of sending it. Refused in production (see config/container.php).
 */
class LogSmsSender implements SmsSenderInterface
{
    public function __construct(private LoggerInterface $logger) {}

    public function send(string $phone, string $message): void
    {
        $this->logger->notice('SMS not sent (SMS_DRIVER=log)', ['to' => $phone, 'message' => $message]);
    }
}
