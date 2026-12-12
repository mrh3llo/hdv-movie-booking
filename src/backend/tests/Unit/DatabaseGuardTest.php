<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Support\Database;
use App\Support\DatabaseException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DatabaseGuardTest extends TestCase
{
    private function main(): array
    {
        $target = ['host' => 'db.approved-main.supabase.co', 'port' => 5432, 'database' => 'postgres',
            'username' => 'postgres', 'password' => 'test-only-password', 'sslmode' => 'require'];
        $target['approved_target_hash'] = Database::targetFingerprint($target);
        return $target;
    }

    public function testAcceptsApprovedMainWithTls(): void
    {
        Database::assertSafeTestTarget($this->main());
        self::assertTrue(true);
    }

    public function testRejectsAnotherSupabaseProject(): void
    {
        $target = $this->main();
        $target['host'] = 'db.another-project.supabase.co';
        $this->expectException(RuntimeException::class);
        Database::assertSafeTestTarget($target);
    }

    public function testRejectsLocalPostgresEvenWithMatchingPin(): void
    {
        $target = $this->main();
        $target['host'] = '127.0.0.1';
        $target['approved_target_hash'] = Database::targetFingerprint($target);
        $this->expectException(RuntimeException::class);
        Database::assertSafeTestTarget($target);
    }

    public function testRejectsMissingApprovalFingerprint(): void
    {
        $target = $this->main();
        unset($target['approved_target_hash']);
        $this->expectException(RuntimeException::class);
        Database::assertSafeTestTarget($target);
    }

    public function testRejectsConnectionWithoutTls(): void
    {
        $target = $this->main();
        $target['sslmode'] = 'disable';
        $this->expectException(RuntimeException::class);
        Database::assertSafeTestTarget($target);
    }

    public function testPasswordRotationDoesNotChangeTargetIdentity(): void
    {
        $target = $this->main();
        $original = Database::targetFingerprint($target);
        $target['password'] = 'placeholder-rotated';
        self::assertSame($original, Database::targetFingerprint($target));
    }

    public function testMissingProductionFingerprintReportsOnlyItsVariableName(): void
    {
        $target = $this->main();
        $target['approved_target_hash'] = '';

        try {
            Database::assertSafeTestTarget($target);
            self::fail('Expected missing database configuration to be rejected.');
        } catch (DatabaseException $exception) {
            self::assertSame(DatabaseException::CONFIG_MISSING, $exception->category);
            self::assertSame(['MAIN_TARGET_FINGERPRINT'], $exception->diagnosticContext()['missingVariables']);
            self::assertStringNotContainsString('test-only-password', json_encode($exception->diagnosticContext()));
        }
    }

    public function testMissingDatabaseSettingsReportsNamesWithoutValues(): void
    {
        try {
            Database::assertSafeTestTarget([]);
            self::fail('Expected missing database settings to be rejected.');
        } catch (DatabaseException $exception) {
            self::assertSame(DatabaseException::CONFIG_MISSING, $exception->category);
            self::assertSame(
                ['DB_HOST', 'DB_USERNAME', 'DB_PASSWORD', 'MAIN_TARGET_FINGERPRINT'],
                $exception->diagnosticContext()['missingVariables']
            );
            self::assertArrayNotHasKey('password', $exception->diagnosticContext());
        }
    }

    public function testMissingPasswordIsDetectedBeforePdoConstruction(): void
    {
        $target = $this->main();
        unset($target['password']);

        try {
            $database = new Database($target, 'production');
            $database->pdo();
            self::fail('Expected missing database password to be rejected.');
        } catch (DatabaseException $exception) {
            self::assertSame(DatabaseException::CONFIG_MISSING, $exception->category);
            self::assertSame(['DB_PASSWORD'], $exception->diagnosticContext()['missingVariables']);
        }
    }

    public function testRejectsWrongSessionPoolerPortWithSpecificReason(): void
    {
        $target = $this->main();
        $target['host'] = 'aws-0-ap-southeast-1.pooler.supabase.com';
        $target['username'] = 'postgres.project-ref';
        $target['port'] = 6543;
        $target['approved_target_hash'] = Database::targetFingerprint($target);

        try {
            Database::assertSafeTestTarget($target);
            self::fail('Expected non-session pooler port to be rejected.');
        } catch (DatabaseException $exception) {
            self::assertSame(DatabaseException::CONFIG_INVALID, $exception->category);
            self::assertSame('session_pooler_port_must_be_5432', $exception->diagnosticContext()['reason']);
        }
    }
}
