<?php

namespace App\Http;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Checks request fields with Symfony Validator constraints and throws one 422 error
 * with a message per field: {"fields": {"email": "Please enter a valid email."}}.
 */
final class FieldValidator
{
    public function __construct(private readonly ValidatorInterface $validator)
    {
    }

    /** @param array<string, array{0: mixed, 1: list<Constraint>}> $fields */
    public function validate(array $fields): void
    {
        $errors = [];
        foreach ($fields as $name => [$value, $constraints]) {
            $violations = $this->validator->validate($value, $constraints);
            if (\count($violations) > 0) {
                $errors[$name] = (string) $violations[0]->getMessage();
            }
        }
        if ([] !== $errors) {
            throw ApiException::validation($errors);
        }
    }
}
