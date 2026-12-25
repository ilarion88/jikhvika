<?php

declare(strict_types=1);

namespace App\Helpers;

use Psr\Http\Message\ResponseInterface as Response;

class ApiResponse
{
    public static function success(Response $response, $data = null, int $status = 200): Response
    {
        $payload = [
            'success' => true,
            'status'  => $status,
            'data'    => $data,
            'error'   => null,
        ];

        return self::render($response, $payload, $status);
    }

    public static function error(Response $response, string $message, int $status = 400, array $errors = []): Response
    {
        $payload = [
            'success' => false,
            'status'  => $status,
            'message' => $message,
            'errors'  => $errors ?: null, // For validation messages
        ];

        return self::render($response, $payload, $status);
    }

    private static function render(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('Cache-Control', 'no-store')
            ->withStatus($status);
    }
}
