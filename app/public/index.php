<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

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

if ($path !== '/metrics') {
    SessionManager::start();
    $_SESSION['visits'] = ($_SESSION['visits'] ?? 0) + 1;
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

$logger->info('Incoming HTTP request', ['method' => $method, 'uri' => $uri]);
$router = new Router();
$router->get('/', [HomeController::class, 'index']);
$router->post('/', [HomeController::class, 'store']);
$router->post('/notes', [HomeController::class, 'store']);
$router->get('/metrics', [MetricsController::class, 'index']);
$router->get('/register', [FrontendController::class, 'showRegister']);
$router->post('/register', [FrontendController::class, 'register']);
$router->get('/login', [FrontendController::class, 'showLogin']);
$router->post('/login', [FrontendController::class, 'login']);
$router->get('/account', [FrontendController::class, 'account']);
$router->post('/logout', [FrontendController::class, 'logout']);

try {
    $router->dispatch($method, $uri);
    $logger->info('Outgoing HTTP response', ['status' => http_response_code()]);
} catch (Throwable $e) {
    $logger->error('Request processing failed', ['message' => $e->getMessage(), 'uri' => $uri]);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo 'Внутренняя ошибка сервера';
}
