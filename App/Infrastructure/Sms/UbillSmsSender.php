<?php

declare(strict_types=1);

namespace App\Infrastructure\Sms;

use Psr\Log\LoggerInterface;

/**
 * Sends SMS through uBill (https://ubill.ge/api-docs, "POST Send SMS").
 * Chosen with SMS_DRIVER=ubill; settings UBILL_API_KEY, UBILL_BRAND_ID (see env.sample).
 *
 * Messages are sent with otp=true: uBill gives them top priority and applies its own
 * per-number protection (a short cooldown between codes to the same number).
 * The message text is never logged, because it contains the login code.
 */
class UbillSmsSender implements SmsSenderInterface
{
    // uBill statusID values for "Send SMS"
    private const SENT = 0;
    private const OTP_LIMIT = 47;
    private const ERRORS = [
        10 => 'brandID not found (check UBILL_BRAND_ID and that the brand name is approved)',
        20 => 'numbers not found',
        30 => 'empty message text',
        40 => 'not enough SMS on the uBill balance',
        50 => 'no valid numbers',
        60 => 'invalid sendTime',
        90 => 'JSON error',
        99 => 'general error',
    ];

    public function __construct(
        private string $apiKey,
        private int $brandId,
        private LoggerInterface $logger,
        private string $baseUrl = 'https://api.ubill.dev',
    ) {}

    public function send(string $phone, string $message): void
    {
        // uBill wants international format without "+" or "00": "+995599123456" -> "995599123456"
        $number = preg_replace('/^(\+|00)/', '', $phone);

        [$status, $body, $retryAfterHeader] = $this->post('/v1/sms/send', [
            'brandID' => $this->brandId,
            'numbers' => [$number],
            'text'    => $message,
            'otp'     => true,
        ]);

        $json = json_decode($body, true);
        $statusId = is_array($json) && isset($json['statusID']) ? (int)$json['statusID'] : null;
        $context = ['to' => self::mask($number), 'http' => $status, 'statusID' => $statusId, 'message' => $json['message'] ?? null];

        // Sent. (A one-number OTP send is either fully accepted or rejected with statusID 47.)
        if ($status === 200 && $statusId === self::SENT && (int)($json['acceptedCount'] ?? 1) > 0) {
            $this->logger->info('SMS sent via uBill', $context + ['smsID' => $json['smsID'] ?? null]);
            return;
        }

        // uBill's own protection: too many codes to this number in a short time
        if ($statusId === self::OTP_LIMIT || (int)($json['rejectedCount'] ?? 0) > 0) {
            $retryAfter = (int)($json['rejectedNumbers'][0]['retryAfter'] ?? $retryAfterHeader ?? 60);
            $this->logger->warning('SMS refused by uBill OTP protection', $context + ['retryAfter' => $retryAfter]);
            throw new SmsRateLimitedException(max(1, $retryAfter));
        }

        $reason = match (true) {
            $status === 0             => 'could not reach uBill',
            $status === 401           => 'API key invalid or missing permission (check UBILL_API_KEY)',
            $status === 403           => 'server IP address not allowed in uBill',
            $status === 429           => 'uBill API rate limit exceeded',
            $statusId !== null        => self::ERRORS[$statusId] ?? "statusID {$statusId}",
            default                   => "HTTP {$status}",
        };

        $this->logger->error("SMS not sent via uBill: {$reason}", $context);
        throw new SmsNotSentException("uBill: {$reason}");
    }

    /**
     * SMS left on the uBill balance (GET /v1/sms/balance)
     */
    public function balance(): ?int
    {
        [$status, $body] = $this->get('/v1/sms/balance?key=' . rawurlencode($this->apiKey), false);
        $json = json_decode($body, true);

        return $status === 200 && ($json['statusID'] ?? null) === 0 ? (int)$json['sms'] : null;
    }

    /**
     * Registered sender names (GET /v1/sms/brandNames): [{id, name, authorized, createdAt}]
     * uBill answers {"statusID": 0, "brands": [...]} (the docs don't show the wrapper).
     */
    public function brandNames(): ?array
    {
        // Key in the header only: a key in the URL ends up in proxy and server logs
        [$status, $body] = $this->get('/v1/sms/brandNames', true);
        $json = json_decode($body, true);

        if ($status !== 200 || !is_array($json)) {
            return null;
        }

        // The list may come bare or wrapped in a field; accept both
        foreach (['brands', 'brandNames', 'result', 'data'] as $field) {
            if (isset($json[$field]) && is_array($json[$field])) {
                return $json[$field];
            }
        }

        return array_is_list($json) ? $json : null;
    }

    /** @return array{0: int, 1: string, 2: ?int} HTTP status (0 = no connection), body, Retry-After */
    private function post(string $path, array $data): array
    {
        return $this->request($path, [
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['key: ' . $this->apiKey, 'Content-Type: application/json', 'Accept: application/json'],
        ]);
    }

    private function get(string $path, bool $keyHeader): array
    {
        return $this->request($path, [
            CURLOPT_HTTPHEADER => array_merge(['Accept: application/json'], $keyHeader ? ['key: ' . $this->apiKey] : []),
        ]);
    }

    private function request(string $path, array $options): array
    {
        $retryAfter = null;
        $curl = curl_init(rtrim($this->baseUrl, '/') . $path);

        curl_setopt_array($curl, $options + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,     // the visitor is waiting on the login page
            CURLOPT_HEADERFUNCTION => function ($curl, string $line) use (&$retryAfter) {
                if (stripos($line, 'Retry-After:') === 0) {
                    $retryAfter = (int)trim(substr($line, 12));
                }
                return strlen($line);
            },
        ]);

        $body = curl_exec($curl);
        $status = $body === false ? 0 : (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if ($body === false) {
            $this->logger->error('uBill request failed: ' . curl_error($curl), ['path' => strtok($path, '?')]);
        }

        return [$status, $body === false ? '' : (string)$body, $retryAfter];
    }

    /** "995599123456" -> "*******23456" for logs */
    private static function mask(string $number): string
    {
        return str_repeat('*', max(0, strlen($number) - 5)) . substr($number, -5);
    }
}
