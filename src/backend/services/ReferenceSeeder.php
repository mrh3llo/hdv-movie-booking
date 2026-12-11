<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use Throwable;

final class ReferenceSeeder
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function run(array $catalog, string $source): array
    {
        ProvinceSyncService::validate($catalog);
        $owns = !$this->pdo->inTransaction();
        if ($owns) {
            $this->pdo->beginTransaction();
        }
        try {
            $result = (new ProvinceSyncService($this->pdo))->sync($catalog,$source);
            if ($owns) {
                $this->pdo->commit();
            }
            return $result;
        } catch (Throwable $error) {
            if ($owns && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }
}
