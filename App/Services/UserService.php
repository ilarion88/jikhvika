<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\LoginRequestDTO;
use App\DTOs\VerifyCodeRequestDTO;
use App\Entities\UserEntity;
use App\Exceptions\AuthenticationException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ServiceUnavailableException;
use App\Exceptions\TooManyRequestsException;
use App\Helpers\Translator;
use App\Infrastructure\Database\UnitOfWorkInterface;
use App\Infrastructure\Sms\SmsNotSentException;
use App\Infrastructure\Sms\SmsRateLimitedException;
use App\Infrastructure\Sms\SmsSenderInterface;
use App\Repositories\LoginCodeRepositoryInterface;
use App\Repositories\TokenRepositoryInterface;
use App\Repositories\UserRepositoryInterface;
use Firebase\JWT\JWT;

/**
 * Login in two steps:
 *   1. login():  username + password are checked, a 6-digit code is sent by SMS
 *   2. verify(): the code is checked, a session starts (access token + refresh token)
 */
class UserService
{
    // Checked when the username doesn't exist, so a wrong username takes as long as a wrong password
    // and response times don't reveal which usernames exist. (bcrypt hash of a random string)
    private const DUMMY_HASH = '$2y$12$s5KQOonLAvciRPBgz34mI.n7UUpIdzsFvw/fDJUqod.K2Pj78VwSC';

    public function __construct(
        private UnitOfWorkInterface $uow,
        private UserRepositoryInterface $userRepository,
        private TokenRepositoryInterface $tokenRepository,
        private LoginCodeRepositoryInterface $loginCodeRepository,
        private SmsSenderInterface $sms,
        private Translator $t,
    ) {}

    /**
     * Step 1. Returns the challenge id the browser sends back with the code.
     */
    public function login(LoginRequestDTO $dto): array
    {
        $user = $this->userRepository->findAuthByUsername($dto->username);

        $passwordOk = password_verify($dto->password, $user?->password ?? self::DUMMY_HASH);

        if (!$user || !$passwordOk) {
            throw new AuthenticationException($this->t->get('auth.wrong_credentials'));
        }

        // Transparently upgrade the hash if the algorithm/cost has changed
        if (password_needs_rehash($user->password, PASSWORD_DEFAULT)) {
            $this->userRepository->changePassword($user->id, password_hash($dto->password, PASSWORD_DEFAULT));
        }

        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $challenge = bin2hex(random_bytes(32));
        $lifetime = $this->codeLifetime();

        $this->loginCodeRepository->replaceForUser($user->id, hash('sha256', $challenge), $this->hashCode($code), $lifetime);

        try {
            $this->sms->send($user->phone, $this->t->get('sms.login_code', [
                'code'    => $code,
                'minutes' => (int)ceil($lifetime / 60),
            ]));
        } catch (SmsRateLimitedException $e) {
            // The provider's own limit for codes to one number; the details are in the log
            throw new TooManyRequestsException($this->t->get('sms.cooldown', ['seconds' => $e->retryAfter]), $e->retryAfter);
        } catch (SmsNotSentException) {
            // No balance, wrong key or brand, provider down: the reason is in the log
            throw new ServiceUnavailableException($this->t->get('sms.failed'));
        }

        return [
            'challenge'  => $challenge,
            'phone'      => UserEntity::maskPhone($user->phone),
            'expires_in' => $lifetime,
        ];
    }

    /**
     * Step 2. Returns the access token, the user and the refresh token (the controller puts it in a cookie).
     */
    public function verify(VerifyCodeRequestDTO $dto): array
    {
        $loginCode = $this->loginCodeRepository->findActive(hash('sha256', $dto->challenge));

        if (!$loginCode) {
            throw new AuthenticationException($this->t->get('auth.code_expired'));
        }

        $maxAttempts = (int)($_ENV['LOGIN_CODE_MAX_ATTEMPTS'] ?? 5);
        $attempts = $this->loginCodeRepository->addAttempt($loginCode->id);

        if ($attempts > $maxAttempts) {
            $this->loginCodeRepository->markUsed($loginCode->id);
            throw new AuthenticationException($this->t->get('auth.too_many_codes'));
        }

        if (!hash_equals($loginCode->codeHash, $this->hashCode($dto->code))) {
            $left = $maxAttempts - $attempts;

            if ($left <= 0) {
                $this->loginCodeRepository->markUsed($loginCode->id);
                throw new AuthenticationException($this->t->get('auth.too_many_codes'));
            }

            throw new AuthenticationException($left === 1
                ? $this->t->get('auth.wrong_code_last')
                : $this->t->get('auth.wrong_code', ['left' => $left]));
        }

        // Only one request can use a code
        if (!$this->loginCodeRepository->markUsed($loginCode->id)) {
            throw new AuthenticationException($this->t->get('auth.code_used'));
        }

        return $this->startSession($loginCode->userId, $dto->userAgent, $dto->ip);
    }

    /**
     * New access token + new refresh token (the old one stops working)
     */
    public function refresh(string $refreshToken): array
    {
        $session = $this->tokenRepository->findActive(hash('sha256', $refreshToken));

        if (!$session) {
            throw new AuthenticationException($this->t->get('auth.session_ended'));
        }

        $newRefreshToken = bin2hex(random_bytes(32));

        if (!$this->tokenRepository->rotate($session->id, hash('sha256', $newRefreshToken), $this->refreshLifetime())) {
            throw new AuthenticationException($this->t->get('auth.session_ended'));
        }

        return [
            'access_token'  => $this->generateAccessToken($session->userId, $session->id),
            'expires_in'    => $this->accessLifetime(),
            'refresh_token' => $newRefreshToken,
        ];
    }

    public function logout(?string $refreshToken): void
    {
        if ($refreshToken !== null) {
            $this->tokenRepository->revoke(hash('sha256', $refreshToken));
        }
    }

    public function getById(int $userId): UserEntity
    {
        $user = $this->userRepository->findByUserId($userId);

        if (!$user) {
            throw new NotFoundException('User not found.');
        }

        return $user;
    }

    private function startSession(int $userId, ?string $userAgent, ?string $ip): array
    {
        $user = $this->getById($userId);
        $refreshToken = bin2hex(random_bytes(32));

        $sessionId = $this->uow->execute(fn() => $this->tokenRepository->createSession(
            $userId, hash('sha256', $refreshToken), $this->refreshLifetime(), $userAgent, $ip
        ));

        return [
            'access_token'  => $this->generateAccessToken($userId, $sessionId),
            'expires_in'    => $this->accessLifetime(),
            'user'          => $user->toResponseArray(),
            'refresh_token' => $refreshToken,
        ];
    }

    private function generateAccessToken(int $userId, int $sessionId): string
    {
        $now = time();

        $payload = [
            'iat'  => $now,
            'exp'  => $now + $this->accessLifetime(),
            'data' => ['uid' => $userId, 'sid' => $sessionId],
        ];

        return JWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');
    }

    /**
     * Codes are only 6 digits, so they are keyed with the server secret: a leaked database alone
     * can't be used to look codes up.
     */
    private function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, $_ENV['JWT_SECRET']);
    }

    private function codeLifetime(): int
    {
        return (int)($_ENV['LOGIN_CODE_TTL'] ?? 300);
    }

    private function accessLifetime(): int
    {
        return (int)($_ENV['JWT_EXPIRE'] ?? 900);
    }

    private function refreshLifetime(): int
    {
        return (int)($_ENV['JWT_REFRESH_EXPIRE'] ?? 604800);
    }
}
