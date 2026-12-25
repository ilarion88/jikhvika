<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exceptions\TooManyRequestsException;
use App\Helpers\Translator;
use App\Services\RateLimiter;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

/**
 * Limits requests per user (when logged in) or per IP. Several limits can run side by side,
 * each with its own $name (see config/routes.php).
 */
class RateLimitMiddleware implements MiddlewareInterface
{
    public function __construct(
        private RateLimiter $limiter,
        private Translator $t,
        private string $name,
        private int $limit,
        private int $window,
    ) {}

    public function process(Request $request, Handler $handler): Response
    {
        $user = $request->getAttribute('user');

        if ($user) {
            $bucket = "{$this->name}:user:{$user->id}";
        } else {
            // The real IP, set by RKA\Middleware\IpAddress
            $ip = $request->getAttribute('ip_address') ?? $request->getServerParams()['REMOTE_ADDR'] ?? 'unknown';
            $bucket = "{$this->name}:ip:{$ip}";
        }

        $result = $this->limiter->hit($bucket, $this->limit, $this->window);

        if (!$result['allowed']) {
            throw new TooManyRequestsException(
                $this->t->get('rate.too_many', ['minutes' => (int)ceil($result['retry_after'] / 60)]),
                $result['retry_after']
            );
        }

        return $handler->handle($request)
            ->withHeader('X-RateLimit-Limit', (string)$this->limit)
            ->withHeader('X-RateLimit-Remaining', (string)$result['remaining']);
    }
}
