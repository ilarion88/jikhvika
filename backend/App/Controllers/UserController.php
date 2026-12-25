<?php

declare(strict_types=1);

namespace App\Controllers;

use App\DTOs\LoginRequestDTO;
use App\DTOs\VerifyCodeRequestDTO;
use App\Exceptions\AuthenticationException;
use App\Helpers\ApiResponse;
use App\Helpers\RefreshCookie;
use App\Helpers\Translator;
use App\Services\UserService;
use App\Services\Validator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Respect\Validation\Validator as v;

class UserController
{
    public function __construct(
        private UserService $userService,
        private Validator $validator,
        private Translator $t,
    ) {}

    /**
     * POST /api/auth/login {username, password} -> {challenge, phone, expires_in}; an SMS code is sent
     */
    public function login(Request $request, Response $response): Response
    {
        $body = (array)$request->getParsedBody();

        $this->validator->validate($body, [
            'username' => v::stringType()->notEmpty()->length(1, 50)->setName('Username'),
            'password' => v::stringType()->notEmpty()->length(1, 200)->setName('Password'),
        ]);

        $result = $this->userService->login(LoginRequestDTO::fromArray($body));

        return ApiResponse::success($response, $result);
    }

    /**
     * POST /api/auth/verify {challenge, code} -> {access_token, expires_in, user} + refresh cookie
     */
    public function verify(Request $request, Response $response): Response
    {
        $body = (array)$request->getParsedBody();

        $this->validator->validate($body, [
            'challenge' => v::stringType()->regex('/^[a-f0-9]{64}$/')->setName('Challenge'),
            'code'      => v::stringType()->regex('/^\d{6}$/')->setTemplate('The code is 6 digits'),
        ]);

        $result = $this->userService->verify(VerifyCodeRequestDTO::fromArray(
            $body,
            $request->getHeaderLine('User-Agent') ?: null,
            $request->getAttribute('ip_address'),
        ));

        return $this->withSession($request, $response, $result);
    }

    /**
     * POST /api/auth/refresh (refresh cookie) -> {access_token, expires_in} + new refresh cookie
     */
    public function refresh(Request $request, Response $response): Response
    {
        $refreshToken = RefreshCookie::read($request);

        if ($refreshToken === null) {
            throw new AuthenticationException($this->t->get('auth.not_logged_in'));
        }

        return $this->withSession($request, $response, $this->userService->refresh($refreshToken));
    }

    /**
     * POST /api/auth/logout (refresh cookie) -> 204, session ended and cookie removed
     */
    public function logout(Request $request, Response $response): Response
    {
        $this->userService->logout(RefreshCookie::read($request));

        return RefreshCookie::clear($request, $response->withStatus(204));
    }

    /**
     * GET /api/me -> the logged-in user
     */
    public function me(Request $request, Response $response): Response
    {
        $user = $this->userService->getById($request->getAttribute('user')->id);

        return ApiResponse::success($response, $user->toResponseArray());
    }

    /**
     * The refresh token goes into the httpOnly cookie, never into the JSON
     */
    private function withSession(Request $request, Response $response, array $result): Response
    {
        $refreshToken = $result['refresh_token'];
        unset($result['refresh_token']);

        return RefreshCookie::set($request, ApiResponse::success($response, $result), $refreshToken);
    }
}
