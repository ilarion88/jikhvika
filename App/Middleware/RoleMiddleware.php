<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exceptions\AuthorizationException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as Handler;

class RoleMiddleware
{
    public function __construct(private array $allowedRoles) {}

    public function __invoke(Request $request, Handler $handler): Response
    {
        if (!in_array($request->getAttribute('token_roles'), $this->allowedRoles, true)) {
            throw new AuthorizationException('Access Denied: Not Authorized.');
        }

        return $handler->handle($request);
    }
}
