<?php

declare(strict_types=1);

namespace App\Tests\Support;

use PDO;
use PHPUnit\Framework\TestCase;

abstract class DatabaseTestCase extends TestCase
{
    protected PDO $pdo;
    protected string $runId;

    protected function setUp(): void
    {
        if (!isset($GLOBALS['test_pdo']) || !$GLOBALS['test_pdo'] instanceof PDO) {
            $message = 'Supabase Main chưa kết nối hoặc chưa đạt identity/freeze gate.';
            if (isset($GLOBALS['test_db_error'])) {
                $message .= ' ' . $GLOBALS['test_db_error'];
            }
            $this->markTestSkipped($message);
        }

        $this->pdo = $GLOBALS['test_pdo'];
        $this->runId = 'it-' . bin2hex(random_bytes(12));
        $GLOBALS['test_config']['auth']['test_run_id'] = $this->runId;
        if (!$this->pdo->inTransaction()) {
            $this->pdo->beginTransaction();
            $this->pdo->exec("SET LOCAL lock_timeout='1s'");
            $this->pdo->exec("SET LOCAL statement_timeout='10s'");
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->pdo) && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    protected function savepoint(string $name): void
    {
        $this->pdo->exec('SAVEPOINT ' . $name);
    }

    protected function rollbackToSavepoint(string $name): void
    {
        $this->pdo->exec('ROLLBACK TO SAVEPOINT ' . $name);
    }

    /**
     * @param array<string, mixed> $params
     */
    protected function insert(string $sql, array $params = []): string
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $id = $statement->fetchColumn();
        $statement->closeCursor();

        return (string) $id;
    }
}
