<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\LanguageContext;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as Handler;

/**
 * API language: ?lang= first, then Accept-Language, then Georgian.
 * (Pages take it from the URL instead, see PathLanguageMiddleware.)
 */
class LanguageMiddleware
{
    public function __construct(private LanguageContext $context) {}

    public function __invoke(Request $request, Handler $handler): Response
    {
        $query = $request->getQueryParams()['lang'] ?? null;

        if (is_string($query)) {
            // An explicit but unknown value falls back to Georgian (setLang handles that)
            $lang = strtolower(trim($query));
        } else {
            $lang = $this->fromAcceptLanguage($request->getHeaderLine('Accept-Language'));
        }

        $this->context->setLang($lang);

        return $handler->handle($request);
    }

    /**
     * Best supported language from a header like "en-GB,en;q=0.9,ka;q=0.8"
     */
    private function fromAcceptLanguage(string $header): string
    {
        $candidates = [];

        foreach (explode(',', strtolower($header)) as $index => $part) {
            $pieces = explode(';', trim($part));
            $primary = explode('-', trim($pieces[0]))[0];

            $quality = 1.0;
            foreach (array_slice($pieces, 1) as $param) {
                if (str_starts_with(trim($param), 'q=')) {
                    $quality = (float)substr(trim($param), 2);
                }
            }

            if (LanguageContext::isSupported($primary) && $quality > 0) {
                // Earlier entries win ties
                $candidates[] = [$quality, -$index, $primary];
            }
        }

        if (!$candidates) {
            return LanguageContext::DEFAULT;
        }

        rsort($candidates);

        return $candidates[0][2];
    }
}
