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

Database::bootEloquent();

$logger = Logger::get();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($uri, PHP_URL_PATH) ?: '/';

$isApi = str_starts_with($path, '/api/');

if ($path !== '/metrics') {
    SessionManager::start();

    if (!$isApi) {
        $_SESSION['visits'] =
            ($_SESSION['visits'] ?? 0) + 1;
    }

    $_SESSION['csrf_token'] ??=
        bin2hex(random_bytes(32));
}

$logger->info('Incoming HTTP request', [
    'method' => $method,
    'uri' => $uri,
]);

// Защита API от CSRF
if ($isApi && $method === 'POST') {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'is_successful' => false,
            'time' => date(DATE_ATOM),
            'error' => 'Invalid CSRF token',
        ]);

        exit;
    }
}

$router = new Router();

// ========================================
// СТАРЫЕ МАРШРУТЫ
// ========================================

$router->get('/', [HomeController::class, 'index']);
$router->post('/', [HomeController::class, 'store']);
$router->post('/notes', [HomeController::class, 'store']);

$router->get('/metrics', [MetricsController::class, 'index']);

// ========================================
// АВТОРИЗАЦИЯ ИЗ ПРЕДЫДУЩЕГО ДЗ
// ========================================

$router->get('/register', [FrontendController::class, 'showRegister']);
$router->post('/register', [FrontendController::class, 'register']);

$router->get('/login', [FrontendController::class, 'showLogin']);
$router->post('/login', [FrontendController::class, 'login']);

$router->get('/account', [FrontendController::class, 'account']);
$router->post('/logout', [FrontendController::class, 'logout']);

// ========================================
// API АВТОРИЗАЦИИ ДЛЯ REACT FRONTEND
// ========================================

$router->get('/api/frontend/csrf', [ApiController::class, 'csrf']);
$router->get('/api/frontend/user', [ApiController::class, 'user']);

$router->post('/api/frontend/register', [ApiController::class, 'register']);
$router->post('/api/frontend/login', [ApiController::class, 'login']);
$router->post('/api/frontend/logout', [ApiController::class, 'logout']);

// ========================================
// API ДОСОК
// ========================================

$router->get('/api/frontend/boards', [ApiController::class, 'boards']);

$router->post('/api/frontend/createBoard', [ApiController::class, 'createBoard']);

$router->post('/api/frontend/editBoard', [ApiController::class, 'editBoard']);

$router->post('/api/frontend/deleteBoard', [ApiController::class, 'deleteBoard']);

// ========================================
// API КОЛОНОК
// ========================================

$router->get('/api/frontend/boardColumns', [ApiController::class, 'columns']);

$router->post('/api/frontend/createBoardColumn', [ApiController::class, 'createColumn']);

$router->post('/api/frontend/editBoardColumn', [ApiController::class, 'editColumn']);

$router->post('/api/frontend/deleteBoardColumn', [ApiController::class, 'deleteColumn']);

$router->post('/api/frontend/moveBoardColumn', [ApiController::class, 'moveColumn']);

// ========================================
// ВЫПОЛНЕНИЕ ЗАПРОСА
// ========================================

try {
    $router->dispatch($method, $uri);

    $logger->info('Outgoing HTTP response', [
        'status' => http_response_code(),
    ]);

} catch (Throwable $e) {
    $status = $e instanceof JsonException ? 400 : 500;

    $logger->error('Request processing failed', [
        'message' => $e->getMessage(),
        'uri' => $uri,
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
        ]);
    } else {
        echo 'Внутренняя ошибка сервера';
    }
}
