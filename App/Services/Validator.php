<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ValidationException;
use Respect\Validation\Exceptions\NestedValidationException;

class Validator
{
    /**
     * Checks $data against Respect rules (field => rule). Returns only the validated fields.
     *
     * @throws ValidationException with the first message per field
     */
    public function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $rule) {
            try {
                $rule->assert($data[$field] ?? null);
            } catch (NestedValidationException $e) {
                $messages = $e->getMessages();
                $errors[$field] = reset($messages); // first error message
            }
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        return array_intersect_key($data, $rules);
    }
}
