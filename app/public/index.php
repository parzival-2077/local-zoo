<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Controller\ApiController;
use App\Controller\FrontendController;
use App\Controller\HomeController;
use App\Controller\MetricsController;
use App\Database;
use App\Logger;
use App\Router;
use App\Session\SessionManager;

// ========================================
// ИНИЦИАЛИЗАЦИЯ ПРИЛОЖЕНИЯ
// ========================================

Database::bootEloquent();

$logger = Logger::get();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($uri, PHP_URL_PATH) ?: '/';

$isApi = str_starts_with($path, '/api/');

// ========================================
// СЕССИИ
// ========================================

// Не создаём сессии для Prometheus
if ($path !== '/metrics') {
    SessionManager::start();

    if (!$isApi) {
        $_SESSION['visits'] =
            ($_SESSION['visits'] ?? 0) + 1;
    }

    $_SESSION['csrf_token'] ??=
        bin2hex(random_bytes(32));
}

// ========================================
// ЛОГИРОВАНИЕ ВХОДЯЩЕГО ЗАПРОСА
// ========================================

$logger->info('Incoming HTTP request', [
    'method' => $method,
    'uri' => $uri,
]);

// ========================================
// CSRF-ЗАЩИТА API
// ========================================

if ($isApi && $method === 'POST') {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'is_successful' => false,
            'time' => date(DATE_ATOM),
            'error' => 'Invalid CSRF token',
        ], JSON_UNESCAPED_UNICODE);

        $logger->warning('Invalid CSRF token', [
            'method' => $method,
            'uri' => $uri,
        ]);

        exit;
    }
}

// ========================================
// ИНИЦИАЛИЗАЦИЯ МАРШРУТИЗАТОРА
// ========================================

$router = new Router();

// ========================================
// СТАРЫЕ МАРШРУТЫ LOCAL ZOO
// ========================================

$router->get(
    '/',
    [HomeController::class, 'index']
);

$router->post(
    '/',
    [HomeController::class, 'store']
);

$router->post(
    '/notes',
    [HomeController::class, 'store']
);

// ========================================
// МОНИТОРИНГ PROMETHEUS
// ========================================

$router->get(
    '/metrics',
    [MetricsController::class, 'index']
);

// ========================================
// СТАРЫЕ PHP-СТРАНИЦЫ АВТОРИЗАЦИИ
// ========================================

$router->get(
    '/register',
    [FrontendController::class, 'showRegister']
);

$router->post(
    '/register',
    [FrontendController::class, 'register']
);

$router->get(
    '/login',
    [FrontendController::class, 'showLogin']
);

$router->post(
    '/login',
    [FrontendController::class, 'login']
);

$router->get(
    '/account',
    [FrontendController::class, 'account']
);

$router->post(
    '/logout',
    [FrontendController::class, 'logout']
);

// ========================================
// API АВТОРИЗАЦИИ ДЛЯ REACT FRONTEND
// ========================================

// Получение CSRF-токена
$router->get(
    '/api/frontend/csrf',
    [ApiController::class, 'csrf']
);

// Получение текущего пользователя
$router->get(
    '/api/frontend/user',
    [ApiController::class, 'user']
);

// Регистрация
$router->post(
    '/api/frontend/register',
    [ApiController::class, 'register']
);

// Авторизация
$router->post(
    '/api/frontend/login',
    [ApiController::class, 'login']
);

// Выход из аккаунта
$router->post(
    '/api/frontend/logout',
    [ApiController::class, 'logout']
);

// ========================================
// API ДОСОК — CRUD
// ========================================

// Получение списка досок
$router->get(
    '/api/frontend/boards',
    [ApiController::class, 'boards']
);

// Создание доски
$router->post(
    '/api/frontend/createBoard',
    [ApiController::class, 'createBoard']
);

// Редактирование доски
$router->post(
    '/api/frontend/editBoard',
    [ApiController::class, 'editBoard']
);

// Удаление доски
$router->post(
    '/api/frontend/deleteBoard',
    [ApiController::class, 'deleteBoard']
);

// ========================================
// API КОЛОНОК — CRUD
// ========================================

// Получение колонок доски
$router->get(
    '/api/frontend/boardColumns',
    [ApiController::class, 'columns']
);

// Создание колонки
$router->post(
    '/api/frontend/createBoardColumn',
    [ApiController::class, 'createColumn']
);

// Редактирование колонки
$router->post(
    '/api/frontend/editBoardColumn',
    [ApiController::class, 'editColumn']
);

// Удаление колонки
$router->post(
    '/api/frontend/deleteBoardColumn',
    [ApiController::class, 'deleteColumn']
);

// Перемещение колонки влево или вправо
$router->post(
    '/api/frontend/moveBoardColumn',
    [ApiController::class, 'moveColumn']
);

// ========================================
// API КАРТОЧЕК — CRUD
// ========================================

// Получение всех карточек доски
$router->get(
    '/api/frontend/cards',
    [ApiController::class, 'cards']
);

// Создание карточки
$router->post(
    '/api/frontend/create-card',
    [ApiController::class, 'createCard']
);

// Редактирование карточки
$router->post(
    '/api/frontend/edit-card',
    [ApiController::class, 'editCard']
);

// Удаление карточки
$router->post(
    '/api/frontend/delete-card',
    [ApiController::class, 'deleteCard']
);

// Перемещение карточки внутри колонки
// или между колонками
$router->post(
    '/api/frontend/move-card',
    [ApiController::class, 'moveCard']
);

// ========================================
// ВЫПОЛНЕНИЕ ЗАПРОСА
// ========================================

try {
    $router->dispatch($method, $uri);

    $logger->info('Outgoing HTTP response', [
        'method' => $method,
        'uri' => $uri,
        'status' => http_response_code(),
    ]);

} catch (Throwable $e) {
    $status = $e instanceof JsonException ? 400 : 500;

    $logger->error('Request processing failed', [
        'message' => $e->getMessage(),
        'method' => $method,
        'uri' => $uri,
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);

    http_response_code($status);

    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'is_successful' => false,
            'time' => date(DATE_ATOM),
            'error' => $status === 400
                ? 'Invalid JSON'
                : 'Internal Server Error',
        ], JSON_UNESCAPED_UNICODE);

    } else {
        header('Content-Type: text/plain; charset=utf-8');

        echo 'Внутренняя ошибка сервера';
    }
}
