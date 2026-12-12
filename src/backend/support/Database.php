<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use PDOException;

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
     * Chỉ cho kết nối Main có fingerprint được duyệt, kể cả khi biến tiến trình ghi đè.
     *
     * @param array<string, mixed> $config
     */
    public static function assertSafeTestTarget(array $config): void
    {
        $missing = [];
        foreach ([
            'host' => 'DB_HOST',
            'username' => 'DB_USERNAME',
            'password' => 'DB_PASSWORD',
            'approved_target_hash' => 'MAIN_TARGET_FINGERPRINT',
        ] as $key => $environmentVariable) {
            $value = $config[$key] ?? null;
            if (!is_string($value) || ($key === 'password' ? $value === '' : trim($value) === '')) {
                $missing[] = $environmentVariable;
            }
        }

        if ($missing !== []) {
            throw new DatabaseException(
                DatabaseException::CONFIG_MISSING,
                'Thiếu cấu hình PostgreSQL bắt buộc.',
                ['missingVariables' => $missing]
            );
        }

        $host = strtolower(trim((string) ($config['host'] ?? '')));
        if (preg_match('/^(?:db\.[a-z0-9-]+\.supabase\.co|[a-z0-9.-]+\.pooler\.supabase\.com)$/', $host) !== 1) {
            throw self::invalidConfiguration('unsupported_host');
        }

        if (!in_array($config['sslmode'] ?? '', ['require', 'verify-ca', 'verify-full'], true)) {
            throw self::invalidConfiguration('tls_required');
        }

        if (!is_int($config['port'] ?? null) || $config['port'] !== 5432) {
            throw self::invalidConfiguration('session_pooler_port_must_be_5432');
        }

        if (!is_string($config['database'] ?? null)
            || preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]*$/', $config['database']) !== 1) {
            throw self::invalidConfiguration('invalid_database_name');
        }

        $username = (string) $config['username'];
        if (str_ends_with($host, '.pooler.supabase.com')
            && preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9-]+$/', $username) !== 1) {
            throw self::invalidConfiguration('invalid_session_pooler_username_format');
        }

        if (!preg_match('/^[a-f0-9]{64}$/i', $config['approved_target_hash'])
            || !hash_equals($config['approved_target_hash'], self::targetFingerprint($config))) {
            throw self::invalidConfiguration('approved_target_fingerprint_mismatch');
        }
    }

    private static function invalidConfiguration(string $reason): DatabaseException
    {
        return new DatabaseException(
            DatabaseException::CONFIG_INVALID,
            'Cấu hình PostgreSQL không hợp lệ hoặc không khớp Supabase Main đã duyệt.',
            ['reason' => $reason]
        );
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

        if (!is_string($this->config['password'] ?? null) || $this->config['password'] === '') {
            throw new DatabaseException(
                DatabaseException::CONFIG_MISSING,
                'Thiếu cấu hình PostgreSQL bắt buộc.',
                ['missingVariables' => ['DB_PASSWORD']]
            );
        }

        if (!in_array('pgsql', PDO::getAvailableDrivers(), true)) {
            throw new DatabaseException(
                DatabaseException::DRIVER_MISSING,
                'PHP chưa nạp PDO_PGSQL.',
                ['requiredExtension' => 'pdo_pgsql']
            );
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
            throw DatabaseException::fromPdoException($exception, true);
        }

        try {
            $pdo->exec("SET TIME ZONE 'UTC'");
            $pdo->exec("SET application_name = 'cinema_booking_api'");

            $identity = $pdo->query("SELECT current_database() AS database_name, session_user AS connection_user,
                COALESCE((SELECT ssl FROM pg_stat_ssl WHERE pid=pg_backend_pid()),false) AS ssl")->fetch();
        } catch (PDOException $exception) {
            throw DatabaseException::fromPdoException($exception, false);
        }

        $configuredUser = (string) $this->config['username'];
        $sessionUser = is_array($identity) ? (string) ($identity['connection_user'] ?? '') : '';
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
            throw self::invalidConfiguration('connected_database_identity_or_tls_mismatch');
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
        $pdo = $this->pdo();
        $ownsTransaction = !$pdo->inTransaction();

        try {
            if ($ownsTransaction) {
                $pdo->beginTransaction();
            }
            $pdo->exec("SET LOCAL statement_timeout = '5000ms'");
            $row = $pdo->query(
                "SELECT 1 AS ready,
                        current_setting('server_version') AS server_version,
                        current_database() AS database_name,
                        to_char(now() AT TIME ZONE 'UTC', 'YYYY-MM-DD\"T\"HH24:MI:SS\"Z\"') AS server_time,
                        COALESCE((SELECT ssl FROM pg_stat_ssl WHERE pid = pg_backend_pid()), false) AS ssl"
            )->fetch();
            if (!is_array($row) || (int) ($row['ready'] ?? 0) !== 1) {
                throw new DatabaseException(
                    DatabaseException::QUERY_FAILED,
                    'Truy vấn kiểm tra PostgreSQL không trả kết quả hợp lệ.',
                    ['reason' => 'health_query_invalid_result']
                );
            }
            if ($ownsTransaction) {
                $pdo->commit();
            }
        } catch (PDOException $exception) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw DatabaseException::fromPdoException($exception, false);
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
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
