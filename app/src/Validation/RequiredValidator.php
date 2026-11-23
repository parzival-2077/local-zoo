<?php

declare(strict_types=1);

namespace App\Validation;

final class RequiredValidator implements ValidatorInterface
{
    public function validate(mixed $value): ?string
    {
        return !is_string($value) || trim($value) === '' ? 'Поле обязательно для заполнения' : null;
    }
}
