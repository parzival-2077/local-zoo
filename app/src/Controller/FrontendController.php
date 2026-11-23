<?php

declare(strict_types=1);

namespace App\Controller;

use App\Auth\AuthService;
use App\Request\LoginRequest;
use App\Request\RegisterRequest;
use App\Response\RequestResponse;

final class FrontendController extends AbstractController
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function showRegister(): void
    {
        if ($this->auth->currentUser() !== null) {
            $this->redirect('/');
            return;
        }
        $title = 'Регистрация';
        $action = '/register';
        $register = true;
        $errors = [];
        $old = [];
        require __DIR__ . '/../../views/auth.php';
    }

    public function register(): void
    {
        $this->checkCsrf();
        $result = (new RegisterRequest($_POST, $this->auth))->execute();
        $this->finish($result, 'Регистрация', '/register', true);
    }

    public function showLogin(): void
    {
        if ($this->auth->currentUser() !== null) {
            $this->redirect('/');
            return;
        }
        $title = 'Вход';
        $action = '/login';
        $register = false;
        $errors = [];
        $old = [];
        require __DIR__ . '/../../views/auth.php';
    }

    public function login(): void
    {
        $this->checkCsrf();
        $result = (new LoginRequest($_POST, $this->auth))->execute();
        $this->finish($result, 'Вход', '/login', false);
    }

    public function account(): void
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            $this->redirect('/login');
            return;
        }
        require __DIR__ . '/../../views/account.php';
    }

    public function logout(): void
    {
        $this->checkCsrf();
        $this->auth->logout();
        $this->redirect('/login');
    }

    private function finish(RequestResponse $result, string $title, string $action, bool $register): void
    {
        if ($result->success) {
            $this->redirect('/');
            return;
        }
        http_response_code(422);
        $errors = $result->errors;
        $old = ['email' => is_string($_POST['email'] ?? null) ? $_POST['email'] : '',
                'name' => is_string($_POST['name'] ?? null) ? $_POST['name'] : ''];
        require __DIR__ . '/../../views/auth.php';
    }

    private function checkCsrf(): void
    {
        $token = $_POST['_csrf'] ?? null;
        if (!is_string($token) || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token)) {
            http_response_code(403);
            exit('Ошибка CSRF: обновите страницу и попробуйте снова');
        }
    }
}
