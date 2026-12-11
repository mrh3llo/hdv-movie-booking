<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Support\Database;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DatabaseGuardTest extends TestCase
{
    private function main(): array
    {
        $target = ['host' => 'db.approved-main.supabase.co', 'port' => 5432, 'database' => 'postgres',
            'username' => 'postgres', 'sslmode' => 'require'];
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
}
