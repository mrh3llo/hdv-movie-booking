<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\Database;
use App\Support\DatabaseException;
use App\Support\Logger;
use App\Support\Request;
use App\Support\Response;
use Throwable;

final class HealthController
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
        private readonly Database $database,
        private readonly Logger $logger
    ) {
    }

    public function show(Request $request): Response
    {
        $started = hrtime(true);

        try {
            $database = $this->database->check();
            $databaseStatus = [
                'status' => 'ok',
                'latencyMs' => round((hrtime(true) - $started) / 1_000_000, 2),
                'serverTime' => $database['server_time'],
            ];
            $status = 'ok';
            $httpStatus = 200;
        } catch (Throwable $exception) {
            $diagnostic = [
                'requestId' => $request->requestId(),
                'exception' => $exception::class,
                'file' => basename($exception->getFile()),
                'line' => $exception->getLine(),
            ];
            $diagnostic = array_merge(
                $diagnostic,
                $exception instanceof DatabaseException
                    ? $exception->diagnosticContext()
                    : [
                        'category' => DatabaseException::QUERY_FAILED,
                        'originalExceptionClass' => $exception::class,
                    ]
            );
            $this->logger->error('health_database_unavailable', $diagnostic);
            error_log('cinema-api: health_database_unavailable ' . json_encode($diagnostic, JSON_UNESCAPED_SLASHES));
            $databaseStatus = [
                'status' => 'down',
                'latencyMs' => round((hrtime(true) - $started) / 1_000_000, 2),
                'message' => 'Không kết nối được cơ sở dữ liệu.',
            ];
            $status = 'degraded';
            $httpStatus = 503;
        }

        return Response::data([
            'status' => $status,
            'service' => 'cinema-booking-api',
            'version' => $this->config['app']['version'],
            'environment' => $this->config['app']['env'],
            'database' => $databaseStatus,
            'time' => gmdate('Y-m-d\TH:i:s\Z'),
        ], $httpStatus);
    }
}
