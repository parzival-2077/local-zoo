<?php

declare(strict_types=1);

namespace App\Response;

final class RequestResponse
{
    public function __construct(
        public readonly bool $success,
        public readonly string $message,
        public readonly array $errors = [],
        public readonly array $data = [],
    ) {}

    public static function ok(string $message, array $data = []): self
    {
        return new self(true, $message, [], $data);
    }

    public static function fail(string $message, array $errors = []): self
    {
        return new self(false, $message, $errors);
    }
}
