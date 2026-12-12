<?php

declare(strict_types=1);

require dirname(__DIR__) . '/htdocs/lib/ApiConfig.php';

$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cinema-frontend-config-' . bin2hex(random_bytes(6));
if (!mkdir($directory, 0700, true)) {
    throw new RuntimeException('Không tạo được thư mục test tạm.');
}

$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $checks++;
    echo 'PASS - ' . $message . PHP_EOL;
};

try {
    $envPath = $directory . DIRECTORY_SEPARATOR . '.env';
    $content = "\xEF\xBB\xBF  # ví dụ kiểm thử\r\n API_BASE_URL = \"https://api.example.test///\" \r\n";
    if (file_put_contents($envPath, $content) === false) {
        throw new RuntimeException('Không ghi được tệp cấu hình test.');
    }

    $loaded = Frontend\ApiConfig::load($directory, null, 'production');
    $check($loaded['url'] === 'https://api.example.test' && $loaded['error'] === null, 'Đọc .env có BOM, whitespace, dấu nháy và CRLF');

    $runtimeOverride = Frontend\ApiConfig::load($directory, 'https://override.example.test/', 'production');
    $check($runtimeOverride['url'] === 'https://override.example.test', 'Biến môi trường runtime được chuẩn hóa và ưu tiên');

    $invalidPath = Frontend\ApiConfig::load($directory, 'https://api.example.test/api/v1', 'production');
    $check($invalidPath['error'] !== null && str_contains($invalidPath['error'], 'không kèm đường dẫn'), 'Từ chối URL API có path');

    $insecureUrl = Frontend\ApiConfig::load($directory, 'http://api.example.test', 'production');
    $check($insecureUrl['error'] !== null, 'Từ chối HTTP ngoài môi trường local/test');

    $localUrl = Frontend\ApiConfig::load($directory, 'http://127.0.0.1:8080/', 'test');
    $check($localUrl['url'] === 'http://127.0.0.1:8080' && $localUrl['error'] === null, 'Cho phép HTTP localhost trong test');

    unlink($envPath);
    $missing = Frontend\ApiConfig::load($directory, null, 'production');
    $check($missing['error'] !== null && str_contains($missing['error'], 'API_BASE_URL'), 'Thiếu cấu hình trả thông báo rõ ràng');
} finally {
    if (is_file($directory . DIRECTORY_SEPARATOR . '.env')) {
        unlink($directory . DIRECTORY_SEPARATOR . '.env');
    }
    rmdir($directory);
}

echo 'Frontend config test: ' . $checks . " PASS\n";
