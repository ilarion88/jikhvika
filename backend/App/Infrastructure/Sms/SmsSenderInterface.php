<?php

declare(strict_types=1);

namespace App\Infrastructure\Sms;

/**
 * Sends a text message. Chosen in config/container.php by SMS_DRIVER.
 */
interface SmsSenderInterface
{
    /**
     * @param string $phone   International format, e.g. "+995599123456"
     * @throws \RuntimeException when the message could not be sent
     */
    public function send(string $phone, string $message): void;
}
