<?php

declare(strict_types=1);

namespace App\Auth;

use App\Model\User;
use App\Response\RequestResponse;
use Illuminate\Database\QueryException;

final class AuthService
{
    public function currentUser(): ?User
    {
        $id = $_SESSION['user_id'] ?? null;
        return is_int($id) && $id > 0 ? User::query()->find($id) : null;
    }

    public function register(string $name, string $email, string $password): RequestResponse
    {
        $email = mb_strtolower(trim($email));
        if (User::query()->where('email', $email)->exists()) {
            return RequestResponse::fail('Регистрация не выполнена', ['email' => 'Этот email уже зарегистрирован']);
        }
        try {
            $user = User::query()->create([
                'name' => trim($name),
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (QueryException $e) {
            // Уникальный индекс в PostgreSQL защищает от одновременных регистраций.
            if (($e->errorInfo[0] ?? '') === '23505') {
                return RequestResponse::fail('Регистрация не выполнена', ['email' => 'Этот email уже зарегистрирован']);
            }
            throw $e;
        }
        $this->setAuthenticatedUser((int) $user->user_id);
        return RequestResponse::ok('Регистрация успешна', ['user_id' => (int) $user->user_id]);
    }

    public function login(string $email, string $password): RequestResponse
    {
        $user = User::query()->where('email', mb_strtolower(trim($email)))->first();
        if ($user === null || !password_verify($password, (string) $user->password_hash)) {
            return RequestResponse::fail('Неверный email или пароль', ['credentials' => 'Неверный email или пароль']);
        }
        $this->setAuthenticatedUser((int) $user->user_id);
        return RequestResponse::ok('Вход выполнен');
    }

    public function logout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }

    private function setAuthenticatedUser(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $id;
    }
}
