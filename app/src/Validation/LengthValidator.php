<?php

declare(strict_types=1);

namespace App\Validation;

final class LengthValidator implements ValidatorInterface
{
    public function __construct(private int $min, private int $max) {}

    public function validate(mixed $value): ?string
    {
        if (!is_string($value)) {
            return 'Ожидается строка';
        }
        $length = mb_strlen($value);
        return $length < $this->min || $length > $this->max
            ? "Длина должна быть от {$this->min} до {$this->max} символов" : null;
    }
}
