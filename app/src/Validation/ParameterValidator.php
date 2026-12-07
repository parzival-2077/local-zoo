<?php

declare(strict_types=1);

namespace App\Validation;

final class ParameterValidator implements ValidatorInterface
{
    public function __construct(
        private readonly string $type
    ) {}

    public function validate(mixed $value): ?string
    {
        $valid = match ($this->type) {
            'id' => (
                is_int($value) || is_string($value)
            ) && filter_var(
                $value,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            ) !== false,

            'boolean' => is_bool($value),

            'color' => $value === null || (
                is_string($value)
                && preg_match('/^[0-9a-fA-F]{6}$/D', $value)
            ),

            'direction' => in_array(
                $value,
                ['left', 'right'],
                true
            ),

            'position' => (
                    is_int($value) || is_string($value)
            ) && filter_var(
                $value,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0]]
            ) !== false,

            'content' => $value === null || (
                is_string($value)
                && mb_strlen($value) <= 10000
            ),

            default => false,
        };

        return $valid ? null : 'Некорректное значение параметра';
    }
}