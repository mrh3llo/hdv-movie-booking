<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Support\Database;
use App\Tests\Support\DatabaseTestCase;

final class SchemaTest extends DatabaseTestCase
{
    public function testAllExpectedTablesExist(): void
    {
        $tables = $this->pdo->query(
            "SELECT table_name FROM information_schema.tables
             WHERE table_schema = 'public' AND table_type = 'BASE TABLE'"
        )->fetchAll(\PDO::FETCH_COLUMN);

        $expected = \App\Support\SchemaState::tables($GLOBALS['test_config']['paths']['src'] . '/database');

        $actual = array_values(array_intersect($tables, $expected));
        sort($actual);

        self::assertSame($expected, $actual);
        self::assertLessThanOrEqual(25, count($expected));
        foreach (['cinema_technologies','membership_plans','subscriptions','promotions','rental_requests',
            'auditorium_reservations','ticket_redemptions','phone_challenges','payment_events',
            'booking_cancellation_requests','refunds'] as $deferred) {
            self::assertNotContains($deferred, $actual);
        }
    }

    public function testScreeningExclusionConstraintExists(): void
    {
        $count = (int) $this->pdo->query(
            "SELECT count(*) FROM pg_constraint
             WHERE conname = 'screenings_no_overlap' AND contype = 'x'"
        )->fetchColumn();

        self::assertSame(1, $count);
    }

    public function testLowerEmailUniqueIndexExists(): void
    {
        $definition = $this->pdo->query(
            "SELECT indexdef FROM pg_indexes
             WHERE schemaname = 'public' AND tablename = 'users' AND indexname = 'users_email_lower_uidx'"
        )->fetchColumn();

        self::assertIsString($definition);
        self::assertStringContainsString('lower(email)', $definition);
    }

    public function testTicketSeatUniqueConstraintExists(): void
    {
        $definition = $this->pdo->query("SELECT pg_get_constraintdef(oid) FROM pg_constraint
            WHERE conrelid='tickets'::regclass AND contype='u'")->fetchColumn();
        self::assertIsString($definition);
        self::assertStringContainsString('UNIQUE',$definition);
    }

    public function testScreeningSeatHeldCheckExists(): void
    {
        $definitions = $this->pdo->query(
            "SELECT pg_get_constraintdef(oid) FROM pg_constraint
             WHERE conrelid = 'screening_seats'::regclass AND contype = 'c'"
        )->fetchAll(\PDO::FETCH_COLUMN);

        $found = false;
        foreach ($definitions as $definition) {
            if (str_contains((string) $definition, 'HELD') && str_contains((string) $definition, 'hold_id')) {
                $found = true;
                break;
            }
        }

        self::assertTrue($found, 'Thiếu CHECK ràng buộc HELD với hold_id/hold_expires_at.');
    }

    public function testDatabaseCheckVerifiesApprovedMainIdentity(): void
    {
        $database = new Database($GLOBALS['test_config']['db'], 'test');
        $info = $database->check();

        self::assertSame($GLOBALS['test_config']['db']['database'], $info['database_name']);
        self::assertTrue($info['ssl']);
        self::assertNotSame('', $info['server_version']);
    }

    public function testMigrationRunnerRejectsStructureChangesAfterFreeze(): void
    {
        $migrator = new \App\Support\Migrator($this->pdo, $GLOBALS['test_config']['paths']['migrations']);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Schema đã freeze');
        $migrator->migrate();
    }
}
