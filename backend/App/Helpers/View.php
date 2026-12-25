<?php

declare(strict_types=1);

namespace App\Helpers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Throwable;

/**
 * Renders a page: views/pages/{page}.php inside views/layout.php (plain PHP templates),
 * or inside views/admin-layout.php for the admin pages ($data['layout']).
 *
 * Every view gets:
 *   $lang        current language ("ka" / "en")
 *   $path        the page path without language prefix ("/ambebi")
 *   $t('key')    interface text (App/Lang), with {placeholders}: $t('key', ['n' => 3])
 *   $e($text)    HTML-escape. Use it for everything that isn't fixed markup.
 *   $url('/x')   page link in the current language; $url('/x', 'en') in another one
 *   $site        config/site.php
 *   $translator  App\Helpers\Translator (for $translator->date())
 * plus whatever the controller passes in $data.
 */
class View
{
    private ?array $site = null;

    public function __construct(
        private Translator $translator,
        private LanguageContext $language,
    ) {}

    public function render(Request $request, Response $response, string $page, array $data = [], int $status = 200): Response
    {
        [, $path] = LanguageContext::fromPath($request->getUri()->getPath());
        $lang = $this->language->getLang();

        $vars = $data + [
            'lang'       => $lang,
            'path'       => $path,
            't'          => fn(string $key, array $params = []): string => $this->translator->get($key, $params),
            'e'          => fn(?string $text): string => htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'url'        => fn(string $pagePath, ?string $inLang = null): string => LanguageContext::url($pagePath, $inLang ?? $lang),
            'site'       => $this->site ??= require APP_ROOT . '/config/site.php',
            'translator' => $this->translator,
        ];

        // Public pages use views/layout.php; the admin pages pass 'layout' => 'admin-layout'
        $layout = $data['layout'] ?? 'layout';

        $vars['content'] = $this->capture("pages/{$page}", $vars);
        $html = $this->capture($layout, $vars);

        $response->getBody()->write($html);

        return $response
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withStatus($status);
    }

    private function capture(string $view, array $vars): string
    {
        $file = APP_ROOT . "/views/{$view}.php";

        // A static closure keeps $this and local variables out of the template's scope
        $render = static function (string $__file, array $__vars): void {
            extract($__vars, EXTR_SKIP);
            require $__file;
        };

        ob_start();
        try {
            $render($file, $vars);
            return (string)ob_get_clean();
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
