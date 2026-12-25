<?php

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Psr\Log\LoggerInterface;

/**
 * One log line per API request (never the body: it can hold passwords and codes)
 */
class RequestLoggerMiddleware
{
    public function __construct(private LoggerInterface $logger) {}

    public function __invoke(Request $request, Handler $handler): Response
    {
        $start = microtime(true);

        $response = $handler->handle($request);

        $logData = [
            'method'     => $request->getMethod(),
            'path'       => $request->getUri()->getPath(),
            'status'     => $response->getStatusCode(),
            'latency_ms' => round((microtime(true) - $start) * 1000, 2),
            'ip'         => $request->getAttribute('ip_address') ?? $request->getServerParams()['REMOTE_ADDR'] ?? 'unknown',
            'user'       => $response->getHeaderLine('X-Logged-User') ?: 'guest',
        ];

        if ($response->getStatusCode() >= 500) {
            $this->logger->error('Server Error on API', $logData);
        } elseif ($response->getStatusCode() >= 400) {
            $this->logger->warning('Client Error/Auth Failure', $logData);
        } else {
            $this->logger->info('API Request Success', $logData);
        }

        return $response->withoutHeader('X-Logged-User');
    }
}
