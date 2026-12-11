<?php

declare(strict_types=1);

use App\Middleware\AccessLogMiddleware;
use App\Support\ApiException;
use App\Support\Database;
use App\Support\Logger;
use App\Support\Request;
use App\Support\Response;
use App\Support\Router;

$config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'bootstrap.php';

$logger = new Logger($config['logging']['dir'], $config['logging']['level']);
$database = new Database($config['db'], $config['app']['env']);
$router = new Router();

$registerRoutes = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'api.php';
$registerRoutes($router, $config, $database, $logger);

$request = Request::capture();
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
    )->withHeader('X-Request-Id', $request->requestId());
} catch (Throwable $exception) {
    $logger->error('unhandled_exception', [
        'requestId' => $request->requestId(),
        'exception' => $exception::class,
        'file' => basename($exception->getFile()),
        'line' => $exception->getLine(),
    ]);

    $response = Response::error(
        500,
        'INTERNAL_ERROR',
        'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.'
    )->withHeader('X-Request-Id', $request->requestId());
}

$response->send($request->method() === 'HEAD');
