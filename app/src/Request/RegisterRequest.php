<?php

declare(strict_types=1);

namespace App\Request;

use App\Auth\AuthService;
use App\Response\RequestResponse;
use App\Validation\EmailValidator;
use App\Validation\LengthValidator;
use App\Validation\RequiredValidator;

final class RegisterRequest extends AbstractRequest
{
    public function __construct(array $input, private readonly AuthService $auth)
    {
        parent::__construct($input);
    }

    protected function rules(): array
    {
        return [
            'name' => [new RequiredValidator(), new LengthValidator(2, 255)],
            'email' => [new RequiredValidator(), new EmailValidator(), new LengthValidator(1, 255)],
            'password' => [new RequiredValidator(), new LengthValidator(8, 255)],
        ];
    }

    protected function handle(): RequestResponse
    {
        if (($this->input['password'] ?? '') !== ($this->input['password_confirmation'] ?? null)) {
            return RequestResponse::fail('Пароли не совпадают', ['password_confirmation' => 'Пароли не совпадают']);
        }
        return $this->auth->register(
            (string) $this->input['name'],
            (string) $this->input['email'],
            (string) $this->input['password'],
        );
    }
}
