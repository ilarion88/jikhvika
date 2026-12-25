<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * The language of the current request.
 * Pages: from the URL ("/ambebi" = Georgian, "/en/ambebi" = English), set by PathLanguageMiddleware.
 * API:   from ?lang=, then Accept-Language, set by LanguageMiddleware.
 */
class LanguageContext
{
    // Content languages; each translatable column exists once per language (title_ka, title_en)
    public const SUPPORTED = ['ka', 'en'];

    // Pages in this language have no URL prefix. Also used when a translation is empty.
    public const DEFAULT = 'ka';

    // Each language's name in itself, for the language switch
    public const NAMES = ['ka' => 'ქართული', 'en' => 'English'];

    private string $lang = self::DEFAULT;

    public static function isSupported(string $lang): bool
    {
        return in_array($lang, self::SUPPORTED, true);
    }

    /**
     * "/en/ambebi/3" -> ['en', '/ambebi/3'];  "/ambebi" -> ['ka', '/ambebi']
     *
     * @return array{0: string, 1: string}
     */
    public static function fromPath(string $path): array
    {
        foreach (self::SUPPORTED as $lang) {
            if ($lang === self::DEFAULT) {
                continue;
            }
            if ($path === "/{$lang}" || str_starts_with($path, "/{$lang}/")) {
                return [$lang, substr($path, strlen($lang) + 1) ?: '/'];
            }
        }

        return [self::DEFAULT, $path === '' ? '/' : $path];
    }

    /**
     * A page path in a language: url('/ambebi', 'en') -> "/en/ambebi", url('/', 'ka') -> "/"
     */
    public static function url(string $path, string $lang): string
    {
        if ($lang === self::DEFAULT) {
            return $path;
        }

        return $path === '/' ? "/{$lang}" : "/{$lang}{$path}";
    }

    public function setLang(string $lang): void
    {
        $this->lang = self::isSupported($lang) ? $lang : self::DEFAULT;
    }

    public function getLang(): string
    {
        return $this->lang;
    }

    /**
     * The other languages, for fallbacks: when the Georgian text is empty, show the English one
     */
    public function fallbacks(): array
    {
        return array_values(array_diff(self::SUPPORTED, [$this->lang]));
    }

    /**
     * From per-language texts (['ka' => ..., 'en' => ...]): the current language's,
     * or else the first other language that has one
     */
    public function pick(array $values): string
    {
        foreach ([$this->lang, ...$this->fallbacks()] as $lang) {
            if (trim($values[$lang] ?? '') !== '') {
                return $values[$lang];
            }
        }

        return '';
    }
}
