<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exceptions\AuthenticationException;
use App\Helpers\Translator;
use App\Repositories\TokenRepositoryInterface;
use App\Repositories\UserRepositoryInterface;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as Handler;

/**
 * Checks the "Authorization: Bearer <JWT>" header, makes sure its session wasn't ended
 * (logout), and attaches the user to the request.
 */
class AuthMiddleware
{
    public function __construct(
        private UserRepositoryInterface $users,
        private TokenRepositoryInterface $tokenRepository,
        private Translator $t,
    ) {}

    public function __invoke(Request $request, Handler $handler): Response
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (!str_starts_with($authHeader, 'Bearer ')) {
            throw new AuthenticationException('Authorization header missing');
        }

        try {
            $decoded = JWT::decode(substr($authHeader, 7), new Key($_ENV['JWT_SECRET'], 'HS256'));
        } catch (\Throwable) {
            throw new AuthenticationException('Invalid or expired token');
        }

        $userId = (int)($decoded->data->uid ?? 0);
        $sessionId = (int)($decoded->data->sid ?? 0);

        // Logging out revokes the session, which ends its access tokens straight away
        if (!$sessionId || $this->tokenRepository->isRevoked($sessionId)) {
            throw new AuthenticationException($this->t->get('auth.session_ended'));
        }

        $user = $this->users->findByUserId($userId);
        if (!$user) {
            throw new AuthenticationException('Invalid token payload: user not found');
        }

        $request = $request
            ->withAttribute('user', $user)
            ->withAttribute('token_roles', $user->role)
            ->withAttribute('session_id', $sessionId);

        $response = $handler->handle($request);

        // Passed back up to RequestLoggerMiddleware, which removes it
        return $response->withHeader('X-Logged-User', $user->username);
    }
}
