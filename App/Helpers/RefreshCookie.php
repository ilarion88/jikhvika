<?php

declare(strict_types=1);

namespace App\Helpers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * The refresh token travels only in this cookie: httpOnly (JavaScript can't read it),
 * SameSite=Strict, and sent only to /api/auth. Visitors of the public pages never get it.
 */
final class RefreshCookie
{
    public const NAME = 'jikhvika_refresh';
    private const PATH = '/api/auth';

    public static function read(Request $request): ?string
    {
        $value = $request->getCookieParams()[self::NAME] ?? null;

        return is_string($value) && preg_match('/^[a-f0-9]{64}$/', $value) ? $value : null;
    }

    public static function set(Request $request, Response $response, string $token): Response
    {
        return self::write($request, $response, $token, (int)($_ENV['JWT_REFRESH_EXPIRE'] ?? 604800));
    }

    public static function clear(Request $request, Response $response): Response
    {
        return self::write($request, $response, '', 0);
    }

    private static function write(Request $request, Response $response, string $value, int $maxAge): Response
    {
        $secure = $request->getUri()->getScheme() === 'https'
            || filter_var($_ENV['COOKIE_SECURE'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $cookie = sprintf('%s=%s; Path=%s; Max-Age=%d; HttpOnly; SameSite=Strict%s',
            self::NAME, $value, self::PATH, $maxAge, $secure ? '; Secure' : '');

        return $response->withAddedHeader('Set-Cookie', $cookie);
    }
}
