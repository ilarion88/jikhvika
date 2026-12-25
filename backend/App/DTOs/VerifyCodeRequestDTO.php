<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Step 2 of login: the challenge from step 1 and the code from the SMS,
 * plus who is logging in (stored with the session)
 */
readonly class VerifyCodeRequestDTO
{
    public function __construct(
        public string $challenge,
        public string $code,
        public ?string $userAgent,
        public ?string $ip,
    ) {}

    public static function fromArray(array $data, ?string $userAgent, ?string $ip): self
    {
        return new self(
            challenge: (string)($data['challenge'] ?? throw new \InvalidArgumentException('Challenge is required')),
            code:      (string)($data['code'] ?? throw new \InvalidArgumentException('Code is required')),
            userAgent: $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
            ip:        $ip,
        );
    }
}
