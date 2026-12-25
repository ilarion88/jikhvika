<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\LanguageContext;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as Handler;

/**
 * Page language from the URL: "/ambebi" is Georgian, "/en/ambebi" is English
 */
class PathLanguageMiddleware
{
    public function __construct(private LanguageContext $context) {}

    public function __invoke(Request $request, Handler $handler): Response
    {
        [$lang] = LanguageContext::fromPath($request->getUri()->getPath());

        $this->context->setLang($lang);

        return $handler->handle($request);
    }
}
