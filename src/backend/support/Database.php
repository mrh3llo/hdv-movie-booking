<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private ?PDO $pdo = null;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
        private readonly string $appEnv = 'local'
    ) {
        self::assertSafeTestTarget($config);
    }

    /**
     * Chỉ cho kết nối Main đã duyệt trong .env, kể cả khi môi trường tiến trình ghi đè.
     *
     * @param array<string, mixed> $config
     */
    public static function assertSafeTestTarget(array $config): void
    {
        $host = strtolower(trim((string) ($config['host'] ?? '')));
        if (preg_match('/^(?:db\.[a-z0-9-]+\.supabase\.co|[a-z0-9.-]+\.pooler\.supabase\.com)$/', $host) !== 1
            || !in_array($config['sslmode'] ?? '', ['require', 'verify-ca', 'verify-full'], true)
            || !is_string($config['approved_target_hash'] ?? null)
            || !hash_equals($config['approved_target_hash'], self::targetFingerprint($config))) {
            throw new RuntimeException(
                'Chỉ được dùng Supabase Main đã duyệt trong backend .env và TLS. Không dùng lớp phủ local/Test.'
            );
        }
    }

    public static function targetFingerprint(array $config): string
    {
        return hash('sha256', json_encode([
            strtolower(trim((string) ($config['host'] ?? ''))), (int) ($config['port'] ?? 5432),
            (string) ($config['database'] ?? ''), (string) ($config['username'] ?? ''),
        ], JSON_THROW_ON_ERROR));
    }

    public function pdo(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;connect_timeout=%d;sslmode=%s',
            (string) $this->config['host'],
            (int) $this->config['port'],
            (string) $this->config['database'],
            (int) $this->config['connect_timeout'],
            (string) $this->config['sslmode']
        );

        try {
            $pdo = new PDO(
                $dsn,
                (string) $this->config['username'],
                (string) $this->config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_STRINGIFY_FETCHES => false,
                ]
            );
        } catch (PDOException $exception) {
            $category = preg_match('/resolve|translate host|name resolution/i', $exception->getMessage()) ? 'DNS'
                : (preg_match('/certificate|SSL|TLS/i', $exception->getMessage()) ? 'TLS'
                    : (preg_match('/password authentication|authentication failed/i', $exception->getMessage()) ? 'xác thực' : 'mạng/kết nối'));
            throw new RuntimeException('Không kết nối được PostgreSQL [' . $exception->getCode() . '; ' . $category . ']. Không in credential.', 0, $exception);
        }

        $pdo->exec("SET TIME ZONE 'UTC'");
        $pdo->exec("SET application_name = 'cinema_booking_api'");

        $identity = $pdo->query("SELECT current_database() AS database_name, session_user AS connection_user,
            COALESCE((SELECT ssl FROM pg_stat_ssl WHERE pid=pg_backend_pid()),false) AS ssl")->fetch();
        $configuredUser = (string) $this->config['username'];
        $sessionUser = (string) ($identity['connection_user'] ?? '');
        $expectedPoolerPrefix = explode('.', $configuredUser, 2)[0];
        $isPooler = str_ends_with(strtolower((string) $this->config['host']), '.pooler.supabase.com');
        $userMatches = $isPooler
            ? ($sessionUser === $configuredUser || $sessionUser === $expectedPoolerPrefix)
            : ($sessionUser === $configuredUser);
        $tlsMatches = $isPooler
            ? in_array($this->config['sslmode'] ?? '', ['require', 'verify-ca', 'verify-full'], true)
            : filter_var($identity['ssl'] ?? false, FILTER_VALIDATE_BOOL);
        if (!is_array($identity) || $identity['database_name'] !== $this->config['database']
            || !$userMatches || !$tlsMatches) {
            throw new RuntimeException('Không xác nhận được danh tính/TLS của Main; dừng trước mọi truy vấn nghiệp vụ.');
        }

        $this->pdo = $pdo;

        return $pdo;
    }

    public function identityFingerprint(): string
    {
        $row = $this->pdo()->query('SELECT current_database() AS database_name, session_user AS connection_user')->fetch();
        return hash('sha256', self::targetFingerprint($this->config) . '|' . $row['database_name'] . '|' . $row['connection_user']);
    }

    /**
     * @return array{server_version: string, database_name: string, server_time: string, ssl: bool}
     */
    public function check(): array
    {
        $row = $this->pdo()->query(
            "SELECT current_setting('server_version') AS server_version,
                    current_database() AS database_name,
                    to_char(now() AT TIME ZONE 'UTC', 'YYYY-MM-DD\"T\"HH24:MI:SS\"Z\"') AS server_time,
                    COALESCE((SELECT ssl FROM pg_stat_ssl WHERE pid = pg_backend_pid()), false) AS ssl"
        )->fetch();

        if (!is_array($row)) {
            throw new RuntimeException('Không đọc được thông tin PostgreSQL.');
        }

        return [
            'server_version' => (string) $row['server_version'],
            'database_name' => (string) $row['database_name'],
            'server_time' => (string) $row['server_time'],
            'ssl' => str_ends_with(strtolower((string) $this->config['host']), '.pooler.supabase.com')
                ? in_array($this->config['sslmode'] ?? '', ['require', 'verify-ca', 'verify-full'], true)
                : filter_var($row['ssl'], FILTER_VALIDATE_BOOL),
        ];
    }

    public function disconnect(): void
    {
        $this->pdo = null;
    }

    public function isConnected(): bool
    {
        return $this->pdo instanceof PDO;
    }
}
