<?php

declare(strict_types=1);

putenv('APP_ENV=test');

$publicDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public';
$port = 8099;
$logFile = dirname(__DIR__, 2) . '/logs/cinema-smoke-' . getmypid() . '.log';

$process = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $publicDirectory, $publicDirectory . DIRECTORY_SEPARATOR . 'router.php'],
    [
        0 => ['pipe', 'r'],
        1 => ['file', $logFile, 'a'],
        2 => ['file', $logFile, 'a'],
    ],
    $pipes
);

if (!is_resource($process)) {
    fwrite(STDERR, 'FAIL: không khởi động được PHP built-in server.' . PHP_EOL);
    exit(1);
}
fclose($pipes[0]);

$checks = [];
$exitCode = 0;

try {
    $ready = false;
    for ($attempt = 0; $attempt < 50; $attempt++) {
        $socket = @fsockopen('127.0.0.1', $port, $errorNumber, $errorMessage, 0.2);
        if (is_resource($socket)) {
            fclose($socket);
            $ready = true;
            break;
        }
        usleep(200_000);
    }

    if (!$ready) {
        throw new RuntimeException('Máy chủ smoke test không khởi động trong 10 giây.');
    }

    /**
     * @return array{status: int, body: string, headers: array<string, string>}
     */
    $request = static function (string $method, string $path) use ($port): array {
        $headers = [];
        $curl = curl_init('http://127.0.0.1:' . $port . $path);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$headers): int {
                $position = strpos($line, ':');
                if ($position !== false) {
                    $headers[strtolower(trim(substr($line, 0, $position)))] = trim(substr($line, $position + 1));
                }

                return strlen($line);
            },
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($body === false) {
            throw new RuntimeException('HTTP request lỗi: ' . $error);
        }

        return ['status' => $status, 'body' => (string) $body, 'headers' => $headers];
    };

    $checks[] = static function () use ($request): array {
        $response = $request('GET', '/health');
        $json = json_decode($response['body'], true);
        $ok = $response['status'] === 200
            && is_array($json)
            && ($json['data']['status'] ?? null) === 'ok'
            && ($json['data']['database']['status'] ?? null) === 'ok';

        return ['GET /health trả 200 và database ok', $ok, $response['status'] . ' ' . $response['body']];
    };

    $checks[] = static function () use ($request): array {
        $response = $request('GET', '/api/v1');
        $json = json_decode($response['body'], true);
        $ok = $response['status'] === 200 && ($json['data']['basePath'] ?? null) === '/api/v1';

        return ['GET /api/v1 trả thông tin API', $ok, $response['status'] . ' ' . $response['body']];
    };

    $checks[] = static function () use ($request): array {
        $response = $request('GET', '/api/v1/khong-ton-tai');
        $json = json_decode($response['body'], true);
        $ok = $response['status'] === 404 && ($json['error']['code'] ?? null) === 'NOT_FOUND';

        return ['Đường dẫn không tồn tại trả 404 NOT_FOUND', $ok, $response['status'] . ' ' . $response['body']];
    };

    $checks[] = static function () use ($request): array {
        $response = $request('POST', '/health');
        $json = json_decode($response['body'], true);
        $ok = $response['status'] === 405
            && ($json['error']['code'] ?? null) === 'METHOD_NOT_ALLOWED'
            && str_contains(strtoupper($response['headers']['allow'] ?? ''), 'GET');

        return ['Sai phương thức trả 405 kèm Allow', $ok, $response['status'] . ' ' . $response['body']];
    };

    $checks[] = static function () use ($request): array {
        $response = $request('GET', '/health/');
        $ok = $response['status'] === 200;

        return ['Dấu / cuối được chuẩn hóa', $ok, (string) $response['status']];
    };

    $checks[] = static function () use ($request): array {
        $response = $request('GET', '/khong-ton-tai');
        $body = json_decode($response['body'], true);
        $ok = $response['status'] === 404
            && ($body['error']['code'] ?? null) === 'NOT_FOUND'
            && !str_contains(strtolower($response['body']), 'stack');

        return ['404 không lộ stack trace', $ok, $response['status'] . ' ' . $response['body']];
    };

    foreach ($checks as $check) {
        [$label, $ok, $detail] = $check();
        fwrite(STDOUT, ($ok ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL);
        if (!$ok) {
            $exitCode = 1;
            fwrite(STDOUT, '       ' . $detail . PHP_EOL);
        }
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'FAIL: ' . $exception->getMessage() . PHP_EOL);
    $exitCode = 1;
} finally {
    $status = proc_get_status($process);
    if ($status['running']) {
        proc_terminate($process);
    }
    @proc_close($process);

    if (is_file($logFile)) {
        $log = (string) file_get_contents($logFile);
        if (trim($log) !== '') {
            fwrite(STDOUT, PHP_EOL . '--- server log ---' . PHP_EOL . $log . PHP_EOL);
        }
        @unlink($logFile);
    }
}

fwrite(STDOUT, PHP_EOL . ($exitCode === 0 ? 'Smoke test: PASS' : 'Smoke test: FAIL') . PHP_EOL);
exit($exitCode);
