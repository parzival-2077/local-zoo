<?php

declare(strict_types=1);

namespace App\Request;

use App\Auth\AuthService;
use App\Response\RequestResponse;
use App\Service\CardService;
use App\Validation\RequiredValidator;
use App\Validation\LengthValidator;
use App\Validation\ParameterValidator;

final class CardRequest extends AbstractRequest
{
    public function __construct(
        array $input,
        private readonly string $action,
        private readonly AuthService $auth
    ) {
        parent::__construct($input);
    }

    protected function rules(): array
    {
        $rules = [
            'board_id' => [
                new ParameterValidator('id'),
            ],
        ];

        if (in_array($this->action, [
            'editCard',
            'deleteCard',
            'moveCard',
        ], true)) {
            $rules['card_id'] = [
                new ParameterValidator('id'),
            ];
        }

        if (in_array($this->action, [
            'createCard',
            'moveCard',
        ], true)) {
            $rules['column_id'] = [
                new ParameterValidator('id'),
            ];
        }

        if (
            $this->action === 'createCard'
            || ($this->action === 'editCard'
                && array_key_exists('title', $this->input))
        ) {
            $rules['title'] = [
                new RequiredValidator(),
                new LengthValidator(1, 255),
            ];
        }

        if ($this->action === 'moveCard') {
            $rules['sort_index'] = [
                new ParameterValidator('position'),
            ];
        }

        if (array_key_exists('color', $this->input)) {
            $rules['color'] = [
                new ParameterValidator('color'),
            ];
        }

        if (array_key_exists('content', $this->input)) {
            $rules['content'] = [
                new ParameterValidator('content'),
            ];
        }

        if (array_key_exists('is_archived', $this->input)) {
            $rules['is_archived'] = [
                new ParameterValidator('boolean'),
            ];
        }

        return $rules;
    }

    protected function handle(): RequestResponse
    {
        $user = $this->auth->currentUser();

        if ($user === null) {
            return RequestResponse::fail(
                'Необходимо авторизоваться'
            );
        }

        return (new CardService())->execute(
            $this->action,
            (int) $user->user_id,
            $this->input
        );
    }
}
