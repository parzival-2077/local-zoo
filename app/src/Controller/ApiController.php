<?php

declare(strict_types=1);

namespace App\Controller;
use App\Request\CardRequest;
use App\Auth\AuthService;
use App\Request\LoginRequest;
use App\Request\RegisterRequest;
use App\Request\BoardRequest;
use App\Response\RequestResponse;

final class ApiController extends AbstractController
{
    private function input(): array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            return $_GET;
        }

        $body = file_get_contents('php://input');

        return json_decode(
            $body ?: '{}',
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    private function respond(
        RequestResponse $response,
        int $failureStatus = 422
    ): void {
        $errors = [];

        foreach ($response->errors as $field => $message) {
            $errors[$field] = (array) $message;
        }

        $this->json([
            'is_successful' => $response->success,
            'time' => date(DATE_ATOM),

            ...($response->success
                ? $response->data
                : [
                    'error' => $response->message,
                    'parameter_errors' => $errors,
                ]),

            'csrf_token' => $_SESSION['csrf_token'] ?? null,

        ], $response->success ? 200 : $failureStatus);
    }

    public function csrf(): void
    {
        $this->respond(RequestResponse::ok('OK'));
    }

    public function user(): void
    {
        $user = (new AuthService())->currentUser();

        if ($user === null) {
            $this->respond(
                RequestResponse::fail('Необходимо войти'),
                401
            );

            return;
        }

        $this->respond(
            RequestResponse::ok('OK', $user->toArray())
        );
    }

    public function register(): void
    {
        $input = $this->input();
        $auth = new AuthService();

        // В форме преподавателя нет повторного пароля.
        $input['password_confirmation'] =
            $input['password'] ?? null;

        $result = (new RegisterRequest(
            $input,
            $auth
        ))->execute();

        if (!$result->success) {
            $this->respond($result);
            return;
        }

        $this->user();
    }

    public function login(): void
    {
        $result = (new LoginRequest(
            $this->input(),
            new AuthService()
        ))->execute();

        if (!$result->success) {
            $this->respond($result);
            return;
        }

        $this->user();
    }

    public function logout(): void
    {
        (new AuthService())->logout();

        $this->respond(
            RequestResponse::ok('Выход выполнен')
        );
    }

    private function boardAction(string $action): void
    {
        $auth = new AuthService();

        if ($auth->currentUser() === null) {
            $this->respond(
                RequestResponse::fail(
                    'Необходимо авторизоваться'
                ),
                401
            );

            return;
        }

        $result = (new BoardRequest(
            $this->input(),
            $action,
            $auth
        ))->execute();

        $this->respond($result);
    }

    public function boards(): void
    {
        $this->boardAction('boards');
    }

    public function createBoard(): void
    {
        $this->boardAction('createBoard');
    }

    public function editBoard(): void
    {
        $this->boardAction('editBoard');
    }

    public function deleteBoard(): void
    {
        $this->boardAction('deleteBoard');
    }

    public function columns(): void
    {
        $this->boardAction('columns');
    }

    public function createColumn(): void
    {
        $this->boardAction('createColumn');
    }

    public function editColumn(): void
    {
        $this->boardAction('editColumn');
    }

    public function deleteColumn(): void
    {
        $this->boardAction('deleteColumn');
    }

    public function moveColumn(): void
    {
        $this->boardAction('moveColumn');
    }



    private function cardAction(string $action): void
        {
        $auth = new AuthService();

        if ($auth->currentUser() === null) {
            $this->respond(
                RequestResponse::fail(
                    'Необходимо авторизоваться'
                ),
                401
            );

            return;
        }

        $result = (new CardRequest(
            $this->input(),
            $action,
            $auth
        ))->execute();

        $this->respond($result);
    }

    public function cards(): void
    {
        $this->cardAction('cards');
    }

    public function createCard(): void
    {
        $this->cardAction('createCard');
    }

    public function editCard(): void
    {
        $this->cardAction('editCard');
    }

    public function deleteCard(): void
    {
        $this->cardAction('deleteCard');
    }

    public function moveCard(): void
    {
        $this->cardAction('moveCard');
    }

}