<?php

declare(strict_types=1);

putenv('APP_ENV=test');
require dirname(__DIR__) . '/htdocs/lib/ApiConfig.php';
require dirname(__DIR__) . '/htdocs/lib/ApiClient.php';

$port = 8192;
$probe = @fsockopen('127.0.0.1', $port, $errorNumber, $errorMessage, 0.1);
if (is_resource($probe)) {
    fclose($probe);
    throw new RuntimeException('Cổng kiểm thử đang được sử dụng: ' . $port);
}

$root = dirname(__DIR__);
$process = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $root . '/tests', $root . '/tests/api-fixture.php'],
    [0 => ['pipe', 'r'], 1 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'a'],
        2 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'a']],
    $pipes,
    $root,
    array_merge(getenv(), ['APP_ENV' => 'test'])
);
if (!is_resource($process)) {
    throw new RuntimeException('Không khởi động được API fixture.');
}
fclose($pipes[0]);

$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $checks++;
    echo 'PASS - ' . $message . PHP_EOL;
};

try {
    $ready = false;
    for ($attempt = 0; $attempt < 50; $attempt++) {
        $socket = @fsockopen('127.0.0.1', $port, $errorNumber, $errorMessage, 0.1);
        if (is_resource($socket)) {
            fclose($socket);
            $ready = true;
            break;
        }
        usleep(100_000);
    }
    if (!$ready) {
        throw new RuntimeException('API fixture chưa sẵn sàng.');
    }

    $client = new Frontend\ApiClient('http://127.0.0.1:' . $port . '/', 3);
    $movies = $client->get('/api/v1/movies', ['status' => 'NOW_SHOWING']);
    $check($movies['ok'] && $movies['status'] === 200 && is_array($movies['data']), 'Ghép origin, slash và /api/v1 đúng một lần');

    $post = $client->post('/fixture/echo', ['email' => 'test@example.test'], 'fixture-token');
    $check(
        $post['ok'] && ($post['data']['method'] ?? null) === 'POST'
            && ($post['data']['body']['email'] ?? null) === 'test@example.test'
            && ($post['data']['authorization'] ?? null) === 'Bearer fixture-token'
            && ($post['data']['contentType'] ?? null) === 'application/json',
        'POST gửi JSON và Bearer token'
    );

    $put = $client->put('/fixture/echo', ['name' => 'Fixture']);
    $patch = $client->patch('/fixture/echo', ['name' => 'Fixture']);
    $delete = $client->delete('/fixture/echo');
    $check(($put['data']['method'] ?? null) === 'PUT', 'Hỗ trợ PUT');
    $check(($patch['data']['method'] ?? null) === 'PATCH', 'Hỗ trợ PATCH');
    $check(($delete['data']['method'] ?? null) === 'DELETE', 'Hỗ trợ DELETE');

    $html = $client->get('/fixture/html');
    $check(($html['error']['code'] ?? null) === 'API_INVALID_CONTENT_TYPE' && $html['status'] === 200, 'Phân biệt response HTML với JSON');

    $invalidJson = $client->get('/fixture/invalid-json');
    $check(($invalidJson['error']['code'] ?? null) === 'API_INVALID_JSON', 'Phân biệt JSON sai cú pháp');

    $unexpected = $client->get('/fixture/unexpected');
    $check(($unexpected['error']['code'] ?? null) === 'API_UNEXPECTED_RESPONSE', 'Phát hiện JSON sai envelope');

    $apiError = $client->get('/fixture/api-error');
    $check(
        !$apiError['ok'] && $apiError['status'] === 422
            && ($apiError['error']['code'] ?? null) === 'VALIDATION_ERROR',
        'Giữ nguyên HTTP và lỗi validation của API'
    );

    $redirect = $client->get('/fixture/redirect');
    $check(($redirect['error']['code'] ?? null) === 'API_REDIRECT' && $redirect['status'] === 302, 'Không tự đi theo redirect của API');

    $noContent = $client->delete('/fixture/no-content');
    $check($noContent['ok'] && $noContent['status'] === 204, 'Chấp nhận DELETE 204 không có JSON body');
} finally {
    $status = proc_get_status($process);
    if ($status['running']) {
        proc_terminate($process);
    }
    proc_close($process);
}

echo 'Frontend API client test: ' . $checks . " PASS\n";
