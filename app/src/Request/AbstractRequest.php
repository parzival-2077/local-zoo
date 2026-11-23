<?php

declare(strict_types=1);

namespace App\Request;

use App\Response\RequestResponse;

abstract class AbstractRequest
{
    public function __construct(protected readonly array $input) {}

    /** @return array<string, list<\App\Validation\ValidatorInterface>> */
    abstract protected function rules(): array;

    /** Выполняется после проверки полей: бизнес-проверки и полезная нагрузка. */
    abstract protected function handle(): RequestResponse;

    public function execute(): RequestResponse
    {
        $errors = [];
        foreach ($this->rules() as $field => $validators) {
            $value = $this->input[$field] ?? null;
            foreach ($validators as $validator) {
                $error = $validator->validate($value);
                if ($error !== null) {
                    $errors[$field] = $error;
                    break;
                }
            }
        }
        if ($errors !== []) {
            return RequestResponse::fail('Проверьте введённые данные', $errors);
        }
        return $this->handle();
    }
}
