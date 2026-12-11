<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Support\Logger;
use App\Support\Request;
use App\Support\Response;
use Throwable;

final class AccessLogMiddleware
{
    public function __construct(private readonly Logger $logger)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        $started = hrtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $this->logger->warning('request_failed', [
                'requestId' => $request->requestId(),
                'method' => $request->method(),
                'path' => $request->path(),
                'exception' => $exception::class,
                'durationMs' => self::durationMs($started),
            ]);

            throw $exception;
        }

        $this->logger->info('request', [
            'requestId' => $request->requestId(),
            'method' => $request->method(),
            'path' => $request->path(),
            'status' => $response->status,
            'durationMs' => self::durationMs($started),
            'ip' => $request->ip(),
        ]);

        return $response->withHeader('X-Request-Id', $request->requestId());
    }

    private static function durationMs(int $started): float
    {
        return round((hrtime(true) - $started) / 1_000_000, 2);
    }
}
