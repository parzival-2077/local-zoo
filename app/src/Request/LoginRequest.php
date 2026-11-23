<?php

declare(strict_types=1);

namespace App\Request;

use App\Auth\AuthService;
use App\Response\RequestResponse;
use App\Validation\EmailValidator;
use App\Validation\RequiredValidator;

final class LoginRequest extends AbstractRequest
{
    public function __construct(array $input, private readonly AuthService $auth)
    {
        parent::__construct($input);
    }

    protected function rules(): array
    {
        return [
            'email' => [new RequiredValidator(), new EmailValidator()],
            'password' => [new RequiredValidator()],
        ];
    }

    protected function handle(): RequestResponse
    {
        return $this->auth->login((string) $this->input['email'], (string) $this->input['password']);
    }
}
