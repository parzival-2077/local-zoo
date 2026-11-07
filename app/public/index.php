<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Logger;
use App\Router;
use App\Session\SessionManager;
use App\Controller\HomeController;
use App\Controller\MetricsController;

// Инициализация Eloquent
Database::bootEloquent();

// Инициализация Monolog
$logger = Logger::get();

// Получаем информацию о запросе
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestPath = parse_url($requestUri, PHP_URL_PATH) ?: '/';

// Не создаём пользовательские сессии при сборе метрик
if ($requestPath !== '/metrics') {
    SessionManager::start();

    $_SESSION['visits'] = ($_SESSION['visits'] ?? 0) + 1;
}

// Логируем запрос
$logger->info('Incoming HTTP request', [
    'method' => $requestMethod,
    'uri' => $requestUri,
]);

// Создаём маршрутизатор
$router = new Router();

// Старая функциональность главной страницы
$router->get('/', [HomeController::class, 'index']);
$router->post('/', [HomeController::class, 'store']);

// Дополнительный маршрут для добавления записей
$router->post('/notes', [HomeController::class, 'store']);

// Метрики для Prometheus
$router->get('/metrics', [MetricsController::class, 'index']);

// Обработка запроса
try {
    $router->dispatch($requestMethod, $requestUri);

    $logger->info('Outgoing HTTP response', [
        'status' => http_response_code(),
    ]);
} catch (\Throwable $e) {
    $logger->error('Request processing failed', [
        'message' => $e->getMessage(),
        'uri' => $requestUri,
    ]);

    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');

    echo 'Внутренняя ошибка сервера';
}
