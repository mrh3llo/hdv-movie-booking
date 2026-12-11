<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Tests\Support\DatabaseTestCase;

final class ProvinceMigrationTest extends DatabaseTestCase
{
    public function testProvinceCodesAreUniqueAndLegacyMappingIsPreservedReadOnly(): void
    {
        self::assertSame(0, (int) $this->pdo->query('SELECT count(*) FROM (SELECT external_code FROM provinces WHERE external_code IS NOT NULL GROUP BY external_code HAVING count(*)>1) x')->fetchColumn());
        $codes = $this->pdo->query("SELECT code,external_code FROM provinces WHERE code IN ('HCM','HN','DN')")->fetchAll(\PDO::FETCH_KEY_PAIR);
        foreach ($codes as $code => $external) {
            self::assertSame(['HCM' => '79', 'HN' => '1', 'DN' => '48'][$code], $external);
        }
    }

    public function testScreeningOverlapConstraintIsPresent(): void
    {
        $constraint = $this->pdo->query(
            "SELECT count(*) FROM pg_constraint k JOIN pg_class c ON c.oid=k.conrelid
             WHERE c.relname='screenings' AND k.contype='x'"
        )->fetchColumn();
        self::assertGreaterThanOrEqual(1, (int) $constraint);
    }
}
