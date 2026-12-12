<?php

declare(strict_types=1);

use App\Config\Env;
use App\Support\DatabaseException;

$basePath = dirname(__DIR__);
$srcPath = dirname($basePath);

Env::load($basePath);
$approvedEnvironment = Env::parseFile($basePath . DIRECTORY_SEPARATOR . '.env');
$approvedTarget = [
    'host' => $approvedEnvironment['DB_HOST'] ?? '',
    'port' => (int) ($approvedEnvironment['DB_PORT'] ?? 5432),
    'database' => $approvedEnvironment['DB_DATABASE'] ?? '',
    'username' => $approvedEnvironment['DB_USERNAME'] ?? '',
];

$dbHost = Env::get('DB_HOST', '');
$dbPort = filter_var(Env::get('DB_PORT', '5432'), FILTER_VALIDATE_INT);
if ($dbPort !== 5432) {
    throw new DatabaseException(
        DatabaseException::CONFIG_INVALID,
        'Cổng PostgreSQL phải là 5432 cho Session Pooler.',
        ['invalidVariables' => ['DB_PORT']]
    );
}
$dbConnectTimeout = filter_var(Env::get('DB_CONNECT_TIMEOUT', '8'), FILTER_VALIDATE_INT);
if ($dbConnectTimeout === false || $dbConnectTimeout < 1 || $dbConnectTimeout > 30) {
    throw new DatabaseException(
        DatabaseException::CONFIG_INVALID,
        'DB_CONNECT_TIMEOUT phải là số nguyên từ 1 đến 30.',
        ['invalidVariables' => ['DB_CONNECT_TIMEOUT']]
    );
}
$defaultSslMode = str_contains(strtolower((string) $dbHost), 'supabase.') ? 'require' : 'prefer';

$paymentDriver = Env::get('PAYMENT_DRIVER');
if ($paymentDriver === null) {
    $mode = strtolower((string) Env::get('PAYMENT_MODE', 'simulation'));
    $paymentDriver = $mode === 'simulation' ? 'simulated' : $mode;
}

$holdMinutes = Env::int('SEAT_HOLD_MINUTES', Env::int('BOOKING_HOLD_MINUTES', 10));
$maxSeats = Env::int('MAX_SEATS_PER_BOOKING', Env::int('BOOKING_MAX_SEATS', 8));

return [
    'app' => [
        'name' => Env::get('APP_NAME', 'Cinema Booking API'),
        'env' => Env::get('APP_ENV', 'local'),
        'debug' => Env::bool('APP_DEBUG', false),
        'timezone' => Env::get('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'),
        'version' => '0.2.0-phase02',
    ],
    'db' => [
        'host' => $dbHost,
        'port' => $dbPort,
        'database' => Env::get('DB_DATABASE', 'postgres'),
        'username' => Env::get('DB_USERNAME', ''),
        'password' => Env::raw('DB_PASSWORD', '') ?? '',
        'sslmode' => Env::get('DB_SSLMODE', $defaultSslMode),
        'connect_timeout' => $dbConnectTimeout,
        'approved_target_hash' => ($approvedEnvironment['DB_HOST'] ?? '') !== ''
            ? \App\Support\Database::targetFingerprint($approvedTarget) : Env::get('MAIN_TARGET_FINGERPRINT', ''),
    ],
    'mail' => [
        'provider' => strtolower((string) Env::get('MAIL_PROVIDER', 'log')),
        'from_address' => Env::get('MAIL_FROM_ADDRESS', ''),
        'from_name' => Env::get('MAIL_FROM_NAME', 'Cinema Booking'),
        'google_client_id' => Env::get('GOOGLE_CLIENT_ID', ''),
        'google_client_secret' => Env::get('GOOGLE_CLIENT_SECRET', ''),
        'google_refresh_token' => Env::get('GOOGLE_REFRESH_TOKEN', ''),
        'outbox_dir' => Env::get('MAIL_OUTBOX_DIR', $srcPath . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'mail'),
    ],
    'auth' => [
        'token_ttl_minutes' => Env::int('AUTH_TOKEN_TTL_MINUTES', 10080),
        'verification_ttl_minutes' => Env::int('EMAIL_VERIFICATION_TTL_MINUTES', 1440),
        'reset_ttl_minutes' => Env::int('PASSWORD_RESET_TTL_MINUTES', 60),
        'login_attempts' => Env::int('AUTH_LOGIN_ATTEMPTS', 10),
        'login_window_minutes' => Env::int('AUTH_LOGIN_WINDOW_MINUTES', 15),
        'reset_requests' => Env::int('AUTH_RESET_REQUESTS', 5),
        'reset_window_minutes' => Env::int('AUTH_RESET_WINDOW_MINUTES', 60),
        'verification_resends' => Env::int('AUTH_VERIFICATION_RESENDS', 3),
        'verification_window_minutes' => Env::int('AUTH_VERIFICATION_WINDOW_MINUTES', 60),
        'test_run_id' => Env::get('TEST_RUN_ID', ''),
    ],
    'frontend' => [
        'base_url' => rtrim((string) Env::get('FRONTEND_BASE_URL', 'http://127.0.0.1:8081'), '/'),
    ],
    'booking' => [
        'hold_minutes' => max(1, $holdMinutes),
        'max_seats' => max(1, $maxSeats),
    ],
    'payment' => [
        'driver' => strtolower((string) $paymentDriver),
        'demo_qr_url' => Env::get('DEMO_BANK_QR_IMAGE_URL', Env::get('PAYMENT_QR_IMAGE_URL', '')) ?? '',
    ],
    'logging' => [
        'level' => strtolower((string) Env::get('LOG_LEVEL', 'info')),
        'dir' => $srcPath . DIRECTORY_SEPARATOR . 'logs',
    ],
    'paths' => [
        'base' => $basePath,
        'src' => $srcPath,
        'migrations' => $srcPath . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations',
        'seeds' => $srcPath . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seeds',
        'province_fixture' => $srcPath . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'fixtures' . DIRECTORY_SEPARATOR . 'provinces-v2-2026-12-11.json',
    ],
];
