<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Migration runner forward-only.
 * Mỗi migration chạy trong một transaction và được ghi vào schema_migrations.
 * Không có rollback tự động: khôi phục production bằng backup/restore.
 */
final class Migrator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $migrationsDirectory
    ) {
    }

    public function ensureTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version text PRIMARY KEY,
                applied_at timestamptz NOT NULL DEFAULT now()
            )'
        );
    }

    /**
     * @return array<string, string> version => applied_at
     */
    public function applied(): array
    {
        $this->ensureTable();
        $rows = $this->pdo->query('SELECT version, applied_at FROM schema_migrations ORDER BY version')->fetchAll();
        $result = [];
        foreach ($rows as $row) {
            $result[(string) $row['version']] = (string) $row['applied_at'];
        }

        return $result;
    }

    /**
     * @return array<string, string> version => đường dẫn tệp
     */
    public function files(): array
    {
        $files = glob($this->migrationsDirectory . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        $result = [];
        foreach ($files as $file) {
            $result[basename($file, '.sql')] = $file;
        }
        ksort($result, SORT_STRING);

        return $result;
    }

    /**
     * @return list<string> danh sách version đã áp dụng trong lần chạy này
     */
    public function migrate(?callable $onApplied = null): array
    {
        $freeze = dirname($this->migrationsDirectory) . '/freeze.json';
        if (is_file($freeze) && (json_decode((string) file_get_contents($freeze), true)['status'] ?? null) === 'FROZEN') {
            throw new RuntimeException('Schema đã freeze; mọi thay đổi cấu trúc cần phê duyệt mới.');
        }
        $this->ensureTable();
        $applied = $this->applied();
        $ran = [];

        foreach ($this->files() as $version => $file) {
            if (array_key_exists($version, $applied)) {
                continue;
            }

            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new RuntimeException('Không đọc được migration ' . $version . '.');
            }

            $this->pdo->beginTransaction();
            try {
                if (trim($sql) !== '') {
                    $this->pdo->exec($sql);
                }
                $statement = $this->pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
                $statement->execute(['version' => $version]);
                $this->pdo->commit();
            } catch (Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw new RuntimeException(
                    'Migration ' . $version . ' thất bại: ' . $exception->getMessage(),
                    0,
                    $exception
                );
            }

            $ran[] = $version;
            if ($onApplied !== null) {
                $onApplied($version);
            }
        }

        return $ran;
    }
}
