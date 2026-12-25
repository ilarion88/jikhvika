<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ServiceUnavailableException;
use App\Exceptions\TooManyRequestsException;
use App\Exceptions\ValidationException;
use App\Helpers\LanguageContext;
use App\Helpers\Translator;
use App\Helpers\View;
use DI\NotFoundException as DINotFoundException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Log\LoggerInterface;
use Slim\Exception\HttpException;
use Throwable;

/**
 * Errors for both halves of the app: JSON for /api/*, an HTML error page for everything else.
 */
class ApiErrorHandler
{
    public function __construct(
        private LoggerInterface $logger,
        private View $view,
        private Translator $translator,
        private LanguageContext $language,
    ) {}

    public function __invoke(
        Request $request,
        Throwable $exception,
        bool $displayErrorDetails,
        bool $logErrors,
        bool $logErrorDetails
    ): Response {

        $response = new \Slim\Psr7\Response();

        $statusCode = 500;
        $message = $exception->getMessage() ?: 'Internal Server Error';
        $errors = null;
        $retryAfter = null;

        if ($exception instanceof AuthenticationException) {
            $statusCode = 401;
        } elseif ($exception instanceof AuthorizationException) {
            $statusCode = 403;
        } elseif ($exception instanceof ValidationException) {
            $statusCode = 422;
            $errors = $exception->errors ?: null;
        } elseif ($exception instanceof ConflictException) {
            $statusCode = 409;
            $errors = $exception->errors;
        } elseif ($exception instanceof TooManyRequestsException) {
            $statusCode = 429;
            $retryAfter = $exception->retryAfter;
        } elseif ($exception instanceof ServiceUnavailableException) {
            $statusCode = 503;
        } elseif ($exception instanceof NotFoundException) {
            $statusCode = 404;
            $errors = $exception->errors;
        } elseif ($exception instanceof DINotFoundException) {
            $statusCode = 404;
            $message = 'Resource Not Found';
        } elseif ($exception instanceof HttpException) {
            $statusCode = $exception->getCode();
            if ($statusCode < 400 || $statusCode > 599) {
                $statusCode = 500;
            }
        }

        if ($statusCode >= 500) {
            $this->logger->error($exception->getMessage(), [
                'exception' => $exception,
                'uri' => (string) $request->getUri(),
            ]);

            // Server errors can contain SQL, paths or config details: never show them to visitors.
            // ServiceUnavailableException carries a safe, translated message on purpose.
            if (!$displayErrorDetails && !$exception instanceof ServiceUnavailableException) {
                $message = 'Something went wrong on the server. Please try again later.';
            }
        }

        $path = $request->getUri()->getPath();
        if ($path !== '/api' && !str_starts_with($path, '/api/')) {
            return $this->errorPage($request, $statusCode);
        }

        $payload = [
            'success' => false,
            'status' => $statusCode,
            'message' => $message,
            'errors' => $errors,
        ];

        if ($displayErrorDetails) {
            $payload['debug'] = [
                'type' => get_class($exception),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => explode("\n", $exception->getTraceAsString()),
            ];
        }

        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $response = $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($statusCode);

        return $retryAfter !== null ? $response->withHeader('Retry-After', (string)$retryAfter) : $response;
    }

    /**
     * The HTML error page, in the language of the URL. 4xx pages say "not found", 5xx "something went wrong".
     */
    private function errorPage(Request $request, int $statusCode): Response
    {
        [$lang] = LanguageContext::fromPath($request->getUri()->getPath());
        $this->language->setLang($lang);

        $kind = $statusCode >= 500 ? '500' : '404';

        try {
            return $this->view->render($request, new \Slim\Psr7\Response(), 'error', [
                'title'   => $this->translator->get("error.{$kind}_title"),
                'heading' => $this->translator->get("error.{$kind}_title"),
                'text'    => $this->translator->get("error.{$kind}_text"),
            ], $statusCode);
        } catch (Throwable $e) {
            // The error page itself failed: plain text, so the visitor still gets an answer
            $this->logger->error('Error page failed: ' . $e->getMessage(), ['exception' => $e]);

            $response = new \Slim\Psr7\Response($statusCode);
            $response->getBody()->write($statusCode >= 500 ? 'Server error' : 'Not found');

            return $response->withHeader('Content-Type', 'text/plain; charset=utf-8');
        }
    }
}
