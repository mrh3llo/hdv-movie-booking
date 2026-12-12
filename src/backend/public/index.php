<?php

declare(strict_types=1);

use App\Middleware\AccessLogMiddleware;
use App\Support\ApiException;
use App\Support\Database;
use App\Support\DatabaseException;
use App\Support\Logger;
use App\Support\Request;
use App\Support\Response;
use App\Support\Router;

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$requestId = null;
$headOnly = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'HEAD';

try {
    $config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'bootstrap.php';

    $logger = new Logger($config['logging']['dir'], $config['logging']['level']);
    $database = new Database($config['db'], $config['app']['env']);
    $router = new Router();

    $registerRoutes = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'api.php';
    $registerRoutes($router, $config, $database, $logger);

    $request = Request::capture();
    $requestId = $request->requestId();
    $accessLog = new AccessLogMiddleware($logger);

    try {
        $response = $accessLog->handle($request, static fn (Request $current): Response => $router->dispatch($current));
    } catch (ApiException $exception) {
        $response = Response::error(
            $exception->status,
            $exception->errorCode,
            $exception->getMessage(),
            $exception->details,
            $exception->headers
        )->withHeader('X-Request-Id', $requestId);
    }

    $response->send($headOnly);
} catch (Throwable $exception) {
    $requestId ??= bin2hex(random_bytes(16));
    $diagnostic = [
        'requestId' => $requestId,
        'exception' => $exception::class,
        'file' => basename($exception->getFile()),
        'line' => $exception->getLine(),
    ];
    $diagnostic = array_merge(
        $diagnostic,
        $exception instanceof DatabaseException
            ? $exception->diagnosticContext()
            : []
    );
    error_log('cinema-api: unhandled_exception ' . json_encode($diagnostic, JSON_UNESCAPED_SLASHES));

    $httpStatus = $exception instanceof DatabaseException ? 503 : 500;
    $errorCode = $exception instanceof DatabaseException ? 'DATABASE_UNAVAILABLE' : 'INTERNAL_ERROR';
    $errorMessage = $exception instanceof DatabaseException
        ? 'Dịch vụ cơ sở dữ liệu tạm thời không khả dụng.'
        : 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';

    if (class_exists(Response::class)) {
        Response::error(
            $httpStatus,
            $errorCode,
            $errorMessage
        )->withHeader('X-Request-Id', $requestId)->send($headOnly);

        return;
    }

    http_response_code($httpStatus);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    header('X-Request-Id: ' . $requestId);
    if (!$headOnly) {
        echo json_encode([
            'error' => [
                'code' => $errorCode,
                'message' => $errorMessage,
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
