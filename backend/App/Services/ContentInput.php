<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ValidationException;
use App\Helpers\LanguageContext;
use App\Helpers\Translator;
use DateTime;

/**
 * Checks what the admin forms send, with messages in the admin's language.
 * Collects every problem, then throws one ValidationException (field => message).
 */
class ContentInput
{
    private array $errors = [];

    public function __construct(private Translator $t) {}

    /**
     * Per-language texts: text($input, 'title', 200) reads title_ka and title_en
     *
     * @return array{title_ka: string, title_en: string}
     */
    public function text(array $input, string $field, int $max, bool $multiline = false): array
    {
        $result = [];

        foreach (LanguageContext::SUPPORTED as $lang) {
            $key = "{$field}_{$lang}";
            $value = is_scalar($input[$key] ?? null) ? (string)$input[$key] : '';
            $value = $multiline ? trim(str_replace(["\r\n", "\r"], "\n", $value)) : trim(preg_replace('/\s+/u', ' ', $value) ?? '');

            if (mb_strlen($value) > $max) {
                $this->errors[$key] = $this->t->get('validation.too_long', ['max' => $max]);
            }

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * At least one language must have the title
     */
    public function requireOne(array $values, string $field): void
    {
        if (implode('', $values) === '') {
            $this->errors["{$field}_" . LanguageContext::DEFAULT] = $this->t->get('validation.title_required');
        }
    }

    public function flag(array $input, string $field): bool
    {
        return filter_var($input[$field] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * "2026-12-25T14:30" (from <input type="datetime-local">) -> "2026-12-25 14:30:00", or null when empty
     */
    public function dateTime(array $input, string $field): ?string
    {
        $value = trim(is_scalar($input[$field] ?? null) ? (string)$input[$field] : '');

        if ($value === '') {
            return null;
        }

        $date = DateTime::createFromFormat('!Y-m-d\TH:i', $value);

        // Rejects impossible dates such as 2026-02-31 (createFromFormat would roll them over)
        if (!$date || $date->format('Y-m-d\TH:i') !== $value) {
            $this->errors[$field] = $this->t->get('validation.date');
            return null;
        }

        return $date->format('Y-m-d H:i:s');
    }

    /**
     * Throws if anything was wrong, and starts over for the next form
     *
     * @throws ValidationException
     */
    public function finish(): void
    {
        $errors = $this->errors;
        $this->errors = [];

        if ($errors) {
            throw new ValidationException($errors, $this->t->get('validation.failed'));
        }
    }
}
