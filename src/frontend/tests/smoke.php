<?php

declare(strict_types=1);

putenv('APP_ENV=test');
putenv('API_BASE_URL=http://127.0.0.1:8080');
putenv('APP_BASE_PATH=');
putenv('APP_BASE_URL=http://127.0.0.1:8081');
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'test';

/**
 * Smoke test website Phase 01.
 *
 * Khởi động API (8080) và website (8081) tạm thời, kiểm tra:
 * - kiểm tra domain root và /movie-booking/ với API thật hoặc fixture cục bộ;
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
function start_server(string $php, array $arguments, int $port, ?array $environment = null): array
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
        dirname(__DIR__, 3),
        $environment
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
        '-S',
        '127.0.0.1:8083',
        '-t',
        $root . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'tests',
        $root . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'api-fixture.php',
    ], 8083);

    $subdirectoryEnvironment = array_merge(getenv(), [
        'APP_ENV' => 'test',
        'TEST_BASE_PATH' => '/movie-booking',
        'API_BASE_URL' => 'http://127.0.0.1:8083',
    ]);
    unset($subdirectoryEnvironment['APP_BASE_PATH'], $subdirectoryEnvironment['APP_BASE_URL']);
    $servers[] = start_server($php, [
        '-d',
        'session.save_path=' . $sessionDirectory,
        '-S',
        '127.0.0.1:8081',
        '-t',
        $root . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'htdocs',
        $root . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'router.php',
    ], 8081);

    $servers[] = start_server($php, [
        '-d',
        'session.save_path=' . $sessionDirectory,
        '-S',
        '127.0.0.1:8082',
        '-t',
        $root . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'htdocs',
        $root . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'router.php',
    ], 8082, $subdirectoryEnvironment);

    $results = [];
    $base = 'http://127.0.0.1:8081';
    require $root . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'htdocs' . DIRECTORY_SEPARATOR . 'bootstrap.php';
    report(
        'URL helper hỗ trợ domain root và giữ nguyên URL API ngoài',
        \Frontend\app_url('/login') === '/login'
            && \Frontend\asset_url('vendor/bootstrap.min.css') === '/assets/vendor/bootstrap.min.css'
            && \Frontend\api_proxy_url('health') === '/api.php?path=health'
            && \Frontend\app_url('https://api.example.test/health') === 'https://api.example.test/health',
        'app_url/asset_url/api_proxy_url sai cấu hình domain root.',
        $results
    );

    $home = http_get($base . '/');
    report(
        'Trang chủ mới trả 200 và hiển thị hero',
        $home['status'] === 200
            && str_contains($home['body'], 'Trải nghiệm điện ảnh')
            && str_contains($home['body'], 'movie-grid'),
        'status=' . $home['status'],
        $results
    );
    report(
        'Trang chủ có tải mục phim và rạp',
        str_contains($home['body'], 'Phim đang chiếu')
            && str_contains($home['body'], 'Hệ thống rạp'),
        'Không thấy các section dữ liệu API.',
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

    $css = http_get($base . '/assets/css/tokens.css');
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

    $subdirectoryBase = 'http://127.0.0.1:8082/movie-booking';
    $subdirectoryHome = http_get($subdirectoryBase . '/');
    $subdirectoryAssets = str_contains($subdirectoryHome['body'], 'href="/movie-booking/assets/vendor/bootstrap.min.css"')
        && str_contains($subdirectoryHome['body'], 'src="/movie-booking/assets/vendor/jquery.min.js"')
        && str_contains($subdirectoryHome['body'], 'href="/movie-booking/movies"')
        && !str_contains($subdirectoryHome['body'], 'href="/movie-booking/movie-booking/');
    report(
        'Subdirectory homepage tạo asset và navigation URLs chính xác',
        $subdirectoryHome['status'] === 200 && $subdirectoryAssets,
        'status=' . $subdirectoryHome['status'],
        $results
    );
    foreach (['vendor/bootstrap.min.css', 'css/tokens.css', 'css/base.css', 'css/components.css',
        'css/layout.css', 'css/customer.css', 'css/admin.css', 'css/responsive.css'] as $asset) {
        $response = http_get($subdirectoryBase . '/assets/' . $asset);
        report(
            'Subdirectory asset tải đúng: ' . $asset,
            $response['status'] === 200 && str_contains($response['type'], 'text/css'),
            'status=' . $response['status'] . ' type=' . $response['type'],
            $results
        );
    }
    foreach (['vendor/jquery.min.js', 'vendor/bootstrap.min.js', 'js/app.js'] as $asset) {
        $response = http_get($subdirectoryBase . '/assets/' . $asset);
        report(
            'Subdirectory JavaScript tải đúng: ' . $asset,
            $response['status'] === 200 && (str_contains($response['type'], 'javascript') || str_contains($response['type'], 'text/javascript')),
            'status=' . $response['status'] . ' type=' . $response['type'],
            $results
        );
    }
    $subdirectoryLogin = http_get($subdirectoryBase . '/login');
    report(
        'Form và liên kết đăng nhập dùng base path',
        $subdirectoryLogin['status'] === 200
            && str_contains($subdirectoryLogin['body'], 'action="/movie-booking/login"')
            && str_contains($subdirectoryLogin['body'], 'href="/movie-booking/register"'),
        'status=' . $subdirectoryLogin['status'],
        $results
    );
    foreach (['/', '/index.php', '/movies', '/login', '/index.php?page=login'] as $route) {
        $response = http_get($subdirectoryBase . $route);
        report(
            'Subdirectory route hoạt động: ' . ($route === '/' ? 'home' : $route),
            $response['status'] === 200 && !str_contains($response['body'], 'Không tìm thấy trang'),
            'status=' . $response['status'],
            $results
        );
    }
    $subdirectoryProxy = http_get($subdirectoryBase . '/api.php?path=health');
    $subdirectoryProxyJson = json_decode($subdirectoryProxy['body'], true);
    report(
        'API proxy cùng origin hoạt động trong subdirectory',
        $subdirectoryProxy['status'] === 200 && ($subdirectoryProxyJson['data']['status'] ?? null) === 'ok',
        'status=' . $subdirectoryProxy['status'],
        $results
    );
    $subdirectoryNotFound = http_get($subdirectoryBase . '/khong-ton-tai');
    report(
        'Route không tồn tại trong subdirectory trả 404',
        $subdirectoryNotFound['status'] === 404,
        'status=' . $subdirectoryNotFound['status'],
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
