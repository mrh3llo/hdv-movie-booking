<?php

declare(strict_types=1);

putenv('APP_ENV=test');
putenv('API_BASE_URL=http://127.0.0.1:8080');
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'test';

/**
 * Smoke test website Phase 01.
 *
 * Khởi động API (8080) và website (8081) tạm thời, kiểm tra:
 * - trang chủ trả 200 và hiển thị trạng thái API/DB thật;
 * - proxy same-origin /api.php chỉ cho phép danh sách endpoint;
 * - tệp tĩnh /assets/* trả đúng MIME, chặn path traversal;
 * - đường dẫn lạ trả 404;
 * - HTML không chứa lỗi PHP và không lộ credential.
 *
 * Chạy: php src/frontend/tests/smoke.php
 */

$root = dirname(__DIR__, 2);
$backendConfig = require $root . '/backend/config/bootstrap.php';
$php = PHP_BINARY;
$servers = [];
$exitCode = 0;
$sessionDirectory = sys_get_temp_dir() . '/cinema-smoke-sessions-' . getmypid();
mkdir($sessionDirectory, 0700, true);

/**
 * @param list<string> $arguments
 * @return array{process: resource, port: int}
 */
function start_server(string $php, array $arguments, int $port): array
{
    $probe = @fsockopen('127.0.0.1', $port, $errorNumber, $errorMessage, 0.2);
    if (is_resource($probe)) {
        fclose($probe);
        throw new RuntimeException('Cổng ' . $port . ' đã được dùng. Dừng tiến trình đang chạy trước khi smoke test.');
    }

    $process = proc_open(
        array_merge([$php], $arguments),
        [
            0 => ['pipe', 'r'],
            1 => ['file', dirname(__DIR__, 2) . '/logs/cinema-smoke-' . $port . '.log', 'a'],
            2 => ['file', dirname(__DIR__, 2) . '/logs/cinema-smoke-' . $port . '.log', 'a'],
        ],
        $pipes,
        dirname(__DIR__, 3)
    );

    if (!is_resource($process)) {
        throw new RuntimeException('Không khởi động được máy chủ cổng ' . $port . '.');
    }
    fclose($pipes[0]);

    for ($attempt = 0; $attempt < 60; $attempt++) {
        $socket = @fsockopen('127.0.0.1', $port, $errorNumber, $errorMessage, 0.2);
        if (is_resource($socket)) {
            fclose($socket);

            return ['process' => $process, 'port' => $port];
        }
        usleep(200_000);
    }

    throw new RuntimeException('Máy chủ cổng ' . $port . ' không sẵn sàng trong 12 giây.');
}

/**
 * @return array{status: int, body: string, type: string}
 */
function http_get(string $url, bool $rawPath = false): array
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_PATH_AS_IS => $rawPath,
    ]);
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $type = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
    curl_close($curl);

    if ($body === false) {
        throw new RuntimeException('Không gọi được ' . $url);
    }

    return ['status' => $status, 'body' => (string) $body, 'type' => $type];
}

/**
 * @param list<array{0: string, 1: bool}> $results
 */
function report(string $label, bool $ok, string $detail, array &$results): void
{
    $results[] = [$label, $ok];
    fwrite(STDOUT, ($ok ? 'PASS' : 'FAIL') . ' - ' . $label . PHP_EOL);
    if (!$ok) {
        fwrite(STDOUT, '       ' . $detail . PHP_EOL);
    }
}

try {
    $servers[] = start_server($php, [
        '-S',
        '127.0.0.1:8080',
        '-t',
        $root . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'public',
        $root . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'router.php',
    ], 8080);

    $servers[] = start_server($php, [
        '-d',
        'session.save_path=' . $sessionDirectory,
        '-S',
        '127.0.0.1:8081',
        '-t',
        $root . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'htdocs',
        $root . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'router.php',
    ], 8081);

    $results = [];
    $base = 'http://127.0.0.1:8081';

    $home = http_get($base . '/');
    report(
        'Trang chủ trả 200 và đọc được trạng thái API',
        $home['status'] === 200
            && str_contains($home['body'], 'Đang hoạt động')
            && str_contains($home['body'], $backendConfig['app']['version']),
        'status=' . $home['status'],
        $results
    );
    report(
        'Trang chủ hiển thị trạng thái DB kết nối tốt',
        str_contains($home['body'], 'Kết nối tốt'),
        'Không thấy nhãn DB kết nối tốt.',
        $results
    );
    report(
        'HTML không có lỗi PHP',
        preg_match('/Warning|Notice:|Fatal error|Deprecated/', $home['body']) !== 1,
        'Phát hiện thông báo lỗi PHP.',
        $results
    );
    report(
        'HTML không lộ credential/DB host',
        !str_contains($home['body'], 'supabase.co')
            && ($backendConfig['db']['password'] === '' || !str_contains($home['body'], $backendConfig['db']['password']))
            && !str_contains($home['body'], 'eyJhbGci'),
        'Phát hiện chuỗi nhạy cảm trong HTML.',
        $results
    );

    $proxy = http_get($base . '/api.php?path=health');
    $proxyJson = json_decode($proxy['body'], true);
    report(
        'Proxy /api.php?path=health trả JSON health',
        $proxy['status'] === 200 && ($proxyJson['data']['status'] ?? null) === 'ok',
        'status=' . $proxy['status'],
        $results
    );

    $denied = http_get($base . '/api.php?path=api/v1/movies');
    report(
        'Proxy từ chối endpoint ngoài danh sách',
        $denied['status'] === 404,
        'status=' . $denied['status'],
        $results
    );

    $css = http_get($base . '/assets/css/app.css');
    report(
        'Tệp CSS trả đúng MIME',
        $css['status'] === 200 && str_contains($css['type'], 'text/css'),
        'status=' . $css['status'] . ' type=' . $css['type'],
        $results
    );

    $js = http_get($base . '/assets/vendor/jquery.min.js');
    report(
        'Thư viện jQuery cục bộ tải được',
        $js['status'] === 200 && strlen($js['body']) > 50_000,
        'status=' . $js['status'] . ' size=' . strlen($js['body']),
        $results
    );

    $svg = http_get($base . '/assets/img/poster-fallback.svg');
    report(
        'Poster dự phòng (SVG) tải được',
        $svg['status'] === 200 && str_contains($svg['type'], 'image/svg'),
        'status=' . $svg['status'] . ' type=' . $svg['type'],
        $results
    );

    $notFound = http_get($base . '/khong-ton-tai');
    report(
        'Đường dẫn lạ trả 404',
        $notFound['status'] === 404,
        'status=' . $notFound['status'],
        $results
    );

    $traversal = http_get($base . '/assets/../../backend/.env', true);
    report(
        'Chặn path traversal qua /assets',
        in_array($traversal['status'], [403, 404], true),
        'status=' . $traversal['status'],
        $results
    );

    foreach ($results as [, $ok]) {
        if (!$ok) {
            $exitCode = 1;
        }
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'FAIL: ' . $exception->getMessage() . PHP_EOL);
    $exitCode = 1;
} finally {
    foreach ($servers as $server) {
        $status = proc_get_status($server['process']);
        if ($status['running']) {
            proc_terminate($server['process']);
        }
        @proc_close($server['process']);
    }
    foreach (glob($sessionDirectory . '/sess_*') ?: [] as $sessionFile) {
        unlink($sessionFile);
    }
    rmdir($sessionDirectory);
}

fwrite(STDOUT, PHP_EOL . ($exitCode === 0 ? 'Frontend smoke test: PASS' : 'Frontend smoke test: FAIL') . PHP_EOL);
exit($exitCode);
