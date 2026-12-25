<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Interface text (menus, buttons, messages) in the request language.
 * Strings live in App/Lang/{ka,en}.php; a missing key falls back to the other language, then to the key itself.
 */
class Translator
{
    private array $messages = [];

    public function __construct(private LanguageContext $language) {}

    /**
     * @param array<string, string|int> $params - replaces {name} placeholders
     */
    public function get(string $key, array $params = []): string
    {
        $text = $this->load($this->language->getLang())[$key] ?? null;

        foreach ($this->language->fallbacks() as $lang) {
            $text ??= $this->load($lang)[$key] ?? null;
        }

        $text ??= $key;

        foreach ($params as $name => $value) {
            $text = str_replace('{' . $name . '}', (string)$value, $text);
        }

        return $text;
    }

    /**
     * Every string whose key starts with $prefix (prefix removed), e.g. all "js." strings for the page scripts
     */
    public function group(string $prefix): array
    {
        $result = [];

        foreach (array_reverse([$this->language->getLang(), ...$this->language->fallbacks()]) as $lang) {
            foreach ($this->load($lang) as $key => $text) {
                if (str_starts_with($key, $prefix)) {
                    $result[substr($key, strlen($prefix))] = $text;
                }
            }
        }

        return $result;
    }

    /**
     * "2026-12-25" -> "25 December 2026" / "25 დეკემბერი 2026"
     */
    public function date(string $isoDate): string
    {
        $time = strtotime($isoDate);

        if ($time === false) {
            return $isoDate;
        }

        $months = explode(',', $this->get('date.months'));

        return date('j', $time) . ' ' . ($months[(int)date('n', $time) - 1] ?? date('F', $time)) . ' ' . date('Y', $time);
    }

    private function load(string $lang): array
    {
        return $this->messages[$lang] ??= require APP_ROOT . "/App/Lang/{$lang}.php";
    }
}
