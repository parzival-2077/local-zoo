<?php

declare(strict_types=1);

namespace App\Request;

use App\Auth\AuthService;
use App\Response\RequestResponse;
use App\Service\BoardService;
use App\Validation\RequiredValidator;
use App\Validation\LengthValidator;
use App\Validation\ParameterValidator;

final class BoardRequest extends AbstractRequest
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
        $rules = [];

        if (!in_array(
            $this->action,
            ['boards', 'createBoard'],
            true
        )) {
            $rules['board_id'] = [
                new ParameterValidator('id'),
            ];
        }

        if (in_array($this->action, [
            'editColumn',
            'deleteColumn',
            'moveColumn',
        ], true)) {
            $rules['column_id'] = [
                new ParameterValidator('id'),
            ];
        }

        if (in_array($this->action, [
            'createBoard',
            'editBoard',
            'createColumn',
            'editColumn',
        ], true)) {
            $rules['title'] = [
                new RequiredValidator(),
                new LengthValidator(1, 255),
            ];
        }

        if (
            in_array($this->action, [
                'createBoard',
                'editBoard',
            ], true)
            && array_key_exists('is_public', $this->input)
        ) {
            $rules['is_public'] = [
                new ParameterValidator('boolean'),
            ];
        }

        if (
            in_array($this->action, [
                'createColumn',
                'editColumn',
            ], true)
            && array_key_exists('color', $this->input)
        ) {
            $rules['color'] = [
                new ParameterValidator('color'),
            ];
        }

        if ($this->action === 'moveColumn') {
            $rules['direction'] = [
                new ParameterValidator('direction'),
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

        return (new BoardService())->execute(
            $this->action,
            (int) $user->user_id,
            $this->input
        );
    }
}