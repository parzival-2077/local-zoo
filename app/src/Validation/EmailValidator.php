<?php

declare(strict_types=1);

namespace App\Validation;

final class EmailValidator implements ValidatorInterface
{
    public function validate(mixed $value): ?string
    {
        return !is_string($value) || !filter_var($value, FILTER_VALIDATE_EMAIL)
            ? 'Некорректный адрес электронной почты' : null;
    }
}
