<?php

declare(strict_types=1);

// Kiểm thử HTTP thật trên Main đã xác minh/freeze; chỉ tạo và dọn fixture của lần chạy.
use App\Support\Database;
use App\Support\SchemaState;
use App\Services\AuthService;

$securityOnly = in_array('--security-only', $argv, true);
$testRunId = 'it-' . bin2hex(random_bytes(12));
$root = dirname(__DIR__, 3);
$run = $root . '/src/logs/account-test-' . bin2hex(random_bytes(6));
mkdir($run, 0700, true);
$sessionPath = sys_get_temp_dir() . '/cinema-account-sessions-' . bin2hex(random_bytes(6));
mkdir($sessionPath, 0700, true);
$environment = array_merge(getenv(), [
    'APP_ENV' => 'test', 'MAIL_PROVIDER' => 'file', 'MAIL_OUTBOX_DIR' => $run,
    'APP_BASE_PATH' => '/', 'APP_BASE_URL' => 'http://127.0.0.1:8191',
    'API_BASE_URL' => 'http://127.0.0.1:8190', 'FRONTEND_BASE_URL' => 'http://127.0.0.1:8191',
    'TEST_RUN_ID' => $testRunId,
]);
$pdo = null;
$userId = null;
$processes = [];
$checks = 0;
$check = static function (bool $condition, string $label) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException($label);
    }
    $checks++;
    echo 'PASS - ' . $label . PHP_EOL;
};
try {
    if (!$securityOnly) {
        if (getenv('RUN_MAIN_INTEGRATION') !== '1') {
            throw new RuntimeException('E2E Main cần RUN_MAIN_INTEGRATION=1 sau khi schema đã được duyệt và freeze.');
        }
        putenv('APP_ENV=test');
        $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'test';
        $config = require $root . '/src/backend/config/bootstrap.php';
        $database = new Database($config['db'], 'test');
        $pdo = $database->pdo();
        SchemaState::assertFrozen($database, $config['paths']['src'] . '/database');
        $testStarted = $pdo->query('SELECT now()')->fetchColumn();
        $pdo->exec("SET lock_timeout='1s'");
        $pdo->exec("SET statement_timeout='10s'");
    }
    $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
    foreach (['backend' => 8190, 'frontend' => 8191] as $app => $port) {
        $socket = @fsockopen('127.0.0.1', $port, $number, $message, 0.1);
        if (is_resource($socket)) {
            fclose($socket);
            throw new RuntimeException('Cổng kiểm thử đang bận: ' . $port);
        }
        $public = $root . '/src/' . $app . ($app === 'frontend' ? '/htdocs' : '/public');
        $router = $app === 'frontend' ? $root . '/src/frontend/tests/router.php' : $public . '/router.php';
        if ($securityOnly && $app === 'backend') {
            $public = $root . '/src/frontend/tests';
            $router = $public . '/api-fixture.php';
        }
        $process = proc_open([PHP_BINARY, '-d', 'session.save_path=' . $sessionPath, '-S', '127.0.0.1:' . $port,
            '-t', $public, $router], [0 => ['pipe', 'r'], 1 => ['file', $null, 'a'], 2 => ['file', $null, 'a']], $pipes, $root, $environment);
        if (!is_resource($process)) {
            throw new RuntimeException('Không khởi động được máy chủ HTTP thử nghiệm.');
        }
        fclose($pipes[0]);
        $processes[] = $process;
        $ready = false;
        for ($attempt = 0; $attempt < 50; $attempt++) {
            $socket = @fsockopen('127.0.0.1', $port, $number, $message, 0.1);
            if (is_resource($socket)) {
                fclose($socket);
                $ready = true;
                break;
            }
            usleep(100000);
        }
        if (!$ready) {
            throw new RuntimeException('Máy chủ HTTP chưa sẵn sàng.');
        }
    }
    $cookie = '';
    $sessionCookieHeader = '';
    $request = static function (string $method, string $path, array $form = [], ?string $jsonCsrf = null) use (&$cookie, &$sessionCookieHeader): array {
        $headers = [];
        $curl = curl_init('http://127.0.0.1:8191' . $path);
        $options = [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PATH_AS_IS => true,
            CURLOPT_COOKIE => $cookie,
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$headers, &$cookie, &$sessionCookieHeader): int {
                if (str_contains($line, ':')) {
                    [$key, $value] = explode(':', $line, 2);
                    $headers[strtolower(trim($key))] = trim($value);
                    if (strtolower(trim($key)) === 'set-cookie' && str_starts_with(trim($value), 'cinema_session=')) {
                        $cookie = explode(';', trim($value), 2)[0];
                        $sessionCookieHeader = trim($value);
                    }
                }
                return strlen($line);
            }];
        if ($method === 'POST') {
            $options[CURLOPT_POSTFIELDS] = $jsonCsrf === null ? http_build_query($form) : json_encode((object) $form);
            if ($jsonCsrf !== null) {
                $options[CURLOPT_HTTPHEADER] = ['Content-Type: application/json', 'X-CSRF-Token: ' . $jsonCsrf];
            }
        }
        curl_setopt_array($curl, $options);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if ($body === false) {
            throw new RuntimeException('Không gọi được HTTP local.');
        }
        return [$status, $body, $headers];
    };
    $csrf = static function (string $page) use ($request): string {
        [$status, $body] = $request('GET', $page);
        if ($status !== 200 || !preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $body, $matches)) {
            throw new RuntimeException('Không lấy được CSRF từ trang ' . $page);
        }
        return $matches[1];
    };
    foreach (['/register', '/login', '/forgot-password', '/verify', '/reset-password'] as $path) {
        [$status, $body, $headers] = $request('GET', $path);
        $check($status === 200 && !str_contains($body, 'Fatal error'), 'Hiển thị trang ' . $path);
        $check(($headers['cache-control'] ?? '') === 'no-store', 'Không cache trang ' . $path);
    }
    [$status, , $headers] = $request('GET', '/login');
    $check(str_contains(strtolower($sessionCookieHeader), 'httponly') && str_contains(strtolower($sessionCookieHeader), 'samesite=lax'), 'Cookie phiên có HttpOnly và SameSite=Lax');
    [$status] = $request('POST', '/register', ['email' => 'csrf@example.com']);
    $check($status === 403, 'Biểu mẫu từ chối thiếu CSRF');
    [$status] = $request('POST', '/register', ['csrf_token' => $csrf('/register'), 'email' => 'invalid']);
    $check($status === 200, 'Session giữ CSRF hợp lệ qua nhiều request');
    [$status] = $request('POST', '/api.php?path=api/v1/auth/login');
    $check($status === 403, 'Proxy từ chối POST thiếu CSRF');
    [$status] = $request('POST', '/api.php?path=health');
    $check($status === 405, 'Proxy giới hạn phương thức theo route');
    [$status] = $request('GET', '/api.php?path=https://evil.example');
    $check($status === 404, 'Proxy từ chối URL tùy ý');
    [$status, , $headers] = $request('GET', '/profile');
    $check($status === 302 && str_starts_with($headers['location'] ?? '', '/login'),
        'Khách chưa đăng nhập được chuyển về đăng nhập (HTTP ' . $status . ', Location: ' . ($headers['location'] ?? 'trống') . ')');

    if ($securityOnly) {
        foreach (['/bootstrap.php', '/bootstrap.php/extra', '/config/app.php', '/lib/Session.php',
            '/pages/profile/index.php', '/layouts/main.php', '/components/', '/.htaccess', '/.env',
            '/assets/../../backend/.env', '/.env.example', '/%63onfig/app.php', '/lib%2fhelpers.php'] as $path) {
            [$status] = $request('GET', $path);
            $check($status === 403, 'Chặn HTTP nội bộ ' . $path);
        }
        foreach (['js/app.js' => 'javascript',
            'img/poster-fallback.svg' => 'image/svg', 'vendor/bootstrap.min.css' => 'text/css',
            'vendor/bootstrap.min.js' => 'javascript', 'vendor/jquery.min.js' => 'javascript'] as $asset => $type) {
            [$status, $body, $headers] = $request('GET', '/assets/' . $asset);
            $check($status === 200 && strlen($body) > 100 && str_contains($headers['content-type'] ?? '', $type), 'Tải asset ' . $asset);
        }
        foreach (['tokens.css', 'base.css', 'components.css', 'layout.css', 'customer.css', 'admin.css', 'responsive.css'] as $asset) {
            [$status, $body, $headers] = $request('GET', '/assets/css/' . $asset);
            $check($status === 200 && strlen($body) > 20 && str_contains($headers['content-type'] ?? '', 'text/css'), 'Tải CSS design system ' . $asset);
        }
        [$status] = $request('GET', '/khong-ton-tai');
        $check($status === 404, 'Route lạ trả 404');
        [$status] = $request('GET', '/assets/');
        $check($status === 404, 'Không liệt kê thư mục asset');
        [$status, $body] = $request('GET', '/index.php?page=login');
        $check($status === 200 && str_contains($body, 'csrf_token'), 'Entrypoint hỗ trợ query page');
        [$status, $body] = $request('GET', '/api.php?path=health');
        $check($status === 200 && (json_decode($body, true)['data']['status'] ?? '') === 'ok', 'Proxy gọi API giả lập qua cURL');
        [$status, $body] = $request('GET', '/');
        $check($status === 200 && str_contains($body, 'frontend-fixture'), 'Trang chủ đọc API giả lập');
        [$status, $body] = $request('POST', '/login', ['csrf_token' => $csrf('/login'), 'email' => 'wrong@example.com', 'password' => 'wrong']);
        $check($status === 200 && str_contains($body, 'Thông tin đăng nhập không hợp lệ.'), 'Hiển thị lỗi đăng nhập từ API giả lập');
        $before = $cookie;
        [$status, , $headers] = $request('POST', '/login', ['csrf_token' => $csrf('/login'),
            'email' => 'frontend@example.com', 'password' => 'fixture-only', 'next' => 'https://evil.example']);
        $check($status === 302 && ($headers['location'] ?? '') === '/profile' && $cookie !== $before, 'Đăng nhập form đổi session ID và chặn redirect ngoài');
        [$status, $body] = $request('GET', '/profile');
        $check($status === 200 && str_contains($body, 'Khách kiểm thử frontend') && !str_contains($body, 'frontend-fixture-token'), 'Hồ sơ nhận Bearer từ session, không lộ token');
        [$status] = $request('GET', '/admin/users');
        $check($status === 403, 'Customer không mở trang quản trị');
        [$status] = $request('POST', '/logout', ['csrf_token' => $csrf('/profile')]);
        $check($status === 302 && $cookie !== $before, 'Đăng xuất form');
        $before = $cookie;
        [$status, $body] = $request('POST', '/api.php?path=api/v1/auth/login',
            ['email' => 'frontend@example.com', 'password' => 'fixture-only'], $csrf('/login'));
        $loginData = json_decode($body, true)['data'] ?? [];
        $check($status === 200 && isset($loginData['user']) && !isset($loginData['token'])
            && !str_contains($body, 'frontend-fixture-token') && $cookie !== $before, 'Proxy đăng nhập giữ Bearer phía server và đổi session ID');
        [$status] = $request('POST', '/api.php?path=api/v1/auth/logout', [], $csrf('/profile'));
        $check($status === 200, 'Proxy đăng xuất qua API giả lập');
        [$status, , $headers] = $request('GET', '/profile');
        $check($status === 302 && str_starts_with($headers['location'] ?? '', '/login'), 'Sau logout không truy cập được hồ sơ');
        proc_terminate($processes[0]);
        proc_close($processes[0]);
        array_shift($processes);
        [$status, $body] = $request('GET', '/api.php?path=health');
        $errorCode = json_decode($body, true)['error']['code'] ?? '';
        $unavailable = $status === 502 && $errorCode === 'API_UNAVAILABLE';
        $check($unavailable, 'API mất kết nối trả 502 có cấu trúc'
            . ($unavailable ? '' : ' (HTTP ' . $status . ', mã ' . (string) $errorCode . ')'));
        [$status, $body] = $request('GET', '/');
        $check($status === 200 && str_contains($body, 'Không thể kết nối tới API Render.')
            && !str_contains($body, 'Fatal error'), 'Trang chủ hiển thị lỗi khi API mất kết nối');
    }

    if (!$securityOnly) {
        $email = 'e2e-' . $testRunId . '@example.com';
        $password = 'E2e@' . bin2hex(random_bytes(20));
        [$status] = $request('POST', '/register', ['csrf_token' => $csrf('/register'), 'fullName' => 'Khách E2E', 'email' => $email, 'password' => $password]);
        $check($status === 302, 'Đăng ký qua website');
        $statement = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        $userId = $statement->fetchColumn();
        $check(is_string($userId), 'Đăng ký tạo fixture riêng trên Main đã xác minh');
        $mailToken = static function () use ($run): string {
            $files = glob($run . '/*.eml') ?: [];
            usort($files, static fn ($a, $b) => filemtime($b) <=> filemtime($a));
            foreach ($files as $file) {
                if (preg_match('/token=([a-f0-9]{64})/', file_get_contents($file), $match)) {
                    return $match[1];
                }
            }
            throw new RuntimeException('Không tìm thấy email trong hộp thư test cô lập.');
        };
        $verification = $mailToken();
        [$status] = $request('POST', '/verify', ['csrf_token' => $csrf('/verify?token=' . $verification), 'token' => $verification]);
        $check($status === 302, 'Xác minh email qua mock capture');
        $before = $cookie;
        [$status] = $request('POST', '/login', ['csrf_token' => $csrf('/login'), 'email' => $email, 'password' => $password]);
        $check($status === 302 && $cookie !== $before, 'Đăng nhập và đổi session ID');
        [$status, $html] = $request('GET', '/profile');
        $check($status === 200 && str_contains($html, 'Khách E2E') && !str_contains($html, 'auth_token'), 'Hồ sơ hiển thị, không xuất Bearer');
        [$status] = $request('POST', '/profile', ['csrf_token' => $csrf('/profile'), 'fullName' => 'Tên E2E mới', 'phone' => '0900000000']);
        $check($status === 302, 'Cập nhật hồ sơ');
        [$status] = $request('GET', '/admin/users');
        $check($status === 403, 'Khách hàng không vào được quản trị');
        $changedPassword = 'Changed@' . bin2hex(random_bytes(20));
        [$status] = $request('POST', '/profile/password', ['csrf_token' => $csrf('/profile/password'), 'currentPassword' => $password, 'newPassword' => $changedPassword, 'confirmPassword' => $changedPassword]);
        $check($status === 302, 'Đổi mật khẩu');
        $newEmail = 'changed-' . $testRunId . '@example.com';
        [$status] = $request('POST', '/profile/email', ['csrf_token' => $csrf('/profile/email'), 'email' => $newEmail]);
        $check($status === 302, 'Yêu cầu đổi email');
        $statement = $pdo->prepare('SELECT email,token_hash FROM email_verification_tokens WHERE user_id=:id AND used_at IS NULL');
        $statement->execute(['id' => $userId]);
        $pending = $statement->fetch();
        $files = glob($run . '/*.eml') ?: [];
        $newToken = null;
        foreach ($files as $file) {
            preg_match('/token=([a-f0-9]{64})/', file_get_contents($file), $match);
            if (isset($match[1]) && hash('sha256', $match[1]) === $pending['token_hash']) {
                $newToken = $match[1];
            }
        }
        $check(is_string($newToken), 'Bắt được email xác minh địa chỉ mới');
        [$status] = $request('POST', '/verify', ['csrf_token' => $csrf('/verify?token=' . $newToken), 'token' => $newToken]);
        $check($status === 302, 'Xác minh đổi email');
        [$status] = $request('POST', '/forgot-password', ['csrf_token' => $csrf('/forgot-password'), 'email' => $newEmail]);
        $check($status === 200, 'Yêu cầu khôi phục qua website');
        $statement = $pdo->prepare('SELECT token_hash FROM password_reset_tokens WHERE user_id=:id AND used_at IS NULL');
        $statement->execute(['id' => $userId]);
        $resetHash = $statement->fetchColumn();
        $reset = null;
        foreach (glob($run . '/*.eml') ?: [] as $file) {
            preg_match('/token=([a-f0-9]{64})/', file_get_contents($file), $match);
            if (isset($match[1]) && hash('sha256', $match[1]) === $resetHash) {
                $reset = $match[1];
            }
        }
        $check(is_string($reset), 'Bắt được email khôi phục');
        $recoveredPassword = 'Recovered@' . bin2hex(random_bytes(20));
        [$status] = $request('POST', '/reset-password', ['csrf_token' => $csrf('/reset-password?token=' . $reset), 'token' => $reset, 'newPassword' => $recoveredPassword, 'confirmPassword' => $recoveredPassword]);
        $check($status === 302, 'Đặt lại mật khẩu qua website');
        [$status] = $request('POST', '/login', ['csrf_token' => $csrf('/login'), 'email' => $newEmail, 'password' => $recoveredPassword]);
        $check($status === 302, 'Đăng nhập sau khôi phục');
        $pdo->prepare("UPDATE users SET role='ADMIN' WHERE id=:id")->execute(['id' => $userId]);
        $request('POST', '/logout', ['csrf_token' => $csrf('/profile')]);
        $request('POST', '/login', ['csrf_token' => $csrf('/login'), 'email' => $newEmail, 'password' => $recoveredPassword]);
        [$status, $body] = $request('GET', '/admin/users?q=' . rawurlencode($newEmail));
        $check($status === 200 && str_contains($body, $newEmail), 'Quản trị tìm kiếm người dùng');
        [$status, $body] = $request('GET', '/admin/users?userId=' . $userId);
        $check($status === 200 && str_contains($body, 'Chi tiết tài khoản'), 'Quản trị xem chi tiết');
        [$status] = $request('POST', '/logout', ['csrf_token' => $csrf('/profile')]);
        $check($status === 302, 'Đăng xuất');
        [$status] = $request('GET', '/profile');
        $check($status === 302, 'Phiên đã đăng xuất không xem được hồ sơ');
    }
    echo 'HTTP tài khoản: ' . $checks . ' kiểm tra PASS.' . PHP_EOL;
} catch (Throwable $error) {
    echo 'BLOCKED/FAIL - ' . $error->getMessage() . PHP_EOL;
    $exitCode = 1;
} finally {
    foreach ($processes as $process) {
        proc_terminate($process);
        proc_close($process);
    }
    if ($pdo instanceof PDO && isset($email, $testStarted)) {
        try {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pdo->beginTransaction();
            if (is_string($userId)) {
                $owned = $pdo->prepare('SELECT id FROM users WHERE id=:id AND (email=:old OR email=:new) AND created_at>=:started FOR UPDATE');
                $owned->execute(['id'=>$userId,'old'=>$email,'new'=>$newEmail ?? $email,'started'=>$testStarted]);
            } else {
                $owned = $pdo->prepare('SELECT id FROM users WHERE email=:old AND created_at>=:started FOR UPDATE');
                $owned->execute(['old'=>$email,'started'=>$testStarted]);
            }
            $ownedId = $owned->fetchColumn();
            if (is_string($userId) && $ownedId !== $userId) {
                throw new RuntimeException('Fixture đã lệch marker; không dọn bản ghi khác.');
            }
            if (is_string($ownedId) && ($userId === null || $ownedId === $userId)) {
                $pdo->prepare("DELETE FROM audit_logs WHERE actor_user_id=:actor OR (entity_type='users' AND entity_id=:entity AND action='USER_REGISTERED')")
                    ->execute(['actor' => $ownedId, 'entity' => $ownedId]);
                $pdo->prepare('DELETE FROM email_deliveries WHERE (recipient_email=:old OR recipient_email=:new) AND created_at>=:started')
                    ->execute(['old' => $email, 'new' => $newEmail ?? $email, 'started' => $testStarted]);
                $pdo->prepare('DELETE FROM users WHERE id=:id')->execute(['id' => $ownedId]);
            }
            $buckets = [['register','127.0.0.1'], ['login-email',$email], ['login-ip','127.0.0.1'],
                ['login-email',$newEmail ?? $email], ['reset-request',$newEmail ?? $email], ['reset-request-ip','127.0.0.1']];
            $deleteBucket = $pdo->prepare('DELETE FROM rate_limits WHERE bucket=:bucket');
            foreach ($buckets as [$scope,$identifier]) {
                $deleteBucket->execute(['bucket' => AuthService::rateLimitBucket($scope,$identifier,$testRunId)]);
            }
            $pdo->commit();
        } catch (Throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo 'FAIL - Chưa dọn được fixture của lần chạy ' . $testRunId . '; không dọn dữ liệu khác.' . PHP_EOL;
            $exitCode = 1;
        }
    }
    // Chỉ xóa các tệp capture/session do lần chạy này tạo ra trong thư mục riêng.
    foreach (glob($run . '/*') ?: [] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    rmdir($run);
    foreach (glob($sessionPath . '/sess_*') ?: [] as $file) {
        unlink($file);
    }
    rmdir($sessionPath);
}
exit($exitCode ?? 0);
