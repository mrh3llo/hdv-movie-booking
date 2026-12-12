<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Services\AuthService;
use App\Support\Database;
use App\Support\SchemaState;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MainSafetyTest extends TestCase
{
    public function testCandidateSchemaContainsMvpApplicationTables(): void
    {
        $directory = dirname(__DIR__, 3) . '/database';
        $tables = SchemaState::tables($directory);
        self::assertLessThanOrEqual(25, count($tables));
        foreach (['users','auth_tokens','provinces','cinemas','movies','genres','screenings','screening_seats',
            'seat_holds','bookings','booking_items','payments','tickets','email_deliveries','cinema_policies','rate_limits'] as $table) {
            self::assertContains($table, $tables);
        }
        foreach (['membership_plans','subscriptions','promotions','rental_requests','auditorium_reservations',
            'ticket_redemptions','payment_events','refunds','phone_challenges','news'] as $table) {
            self::assertNotContains($table, $tables);
        }
    }

    public function testConsolidatedSchemaMatchesOrderedImmutableMigrations(): void
    {
        $directory = dirname(__DIR__, 3) . '/database';
        $files = [
            $directory . '/migrations/001_initial_schema.sql',
            $directory . '/migrations/002_province_catalog_v2.sql',
            $directory . '/migrations/003_staff_cinema_scope.sql',
        ];
        $expected = implode("\n", array_map(static function (string $file): string {
            return rtrim((string) file_get_contents($file), "\r\n");
        }, $files));
        $actual = rtrim((string) file_get_contents($directory . '/schema.sql'), "\r\n");
        self::assertSame(str_replace("\r\n", "\n", $expected), str_replace("\r\n", "\n", $actual));
    }

    public function testRetiredTicketConstraintIsNotRequiredAfterFinalization(): void
    {
        $names=SchemaState::requiredConstraintNames(dirname(__DIR__,3).'/database');
        self::assertContains('users_staff_cinema_check',$names);
        self::assertNotContains('auditorium_reservations_no_overlap',$names);
        self::assertNotContains('tickets_screening_id_seat_id_key',$names);
    }

    public function testMainTestsNeverExecuteSchemaOrGlobalSeederSetup(): void
    {
        $bootstrap = file_get_contents(dirname(__DIR__) . '/bootstrap.php');
        self::assertStringNotContainsString('->migrate(', $bootstrap);
        foreach (glob(dirname(__DIR__) . '/Integration/*.php') as $path) {
            $source = file_get_contents($path);
            self::assertDoesNotMatchRegularExpression('/\b(?:TRUNCATE|DROP\s+SCHEMA|CREATE\s+SCHEMA)\b/i', $source, basename($path));
            self::assertStringNotContainsString('new DemoSeeder(', $source);
            self::assertStringNotContainsString('->syncFromFixture(', $source);
        }
    }

    public function testRateLimitNamespacesNeverTouchProductionBucket(): void
    {
        $first = 'it-' . str_repeat('a',24);
        $second = 'it-' . str_repeat('b',24);
        $production = AuthService::rateLimitBucket('login-email','test@example.com');
        self::assertSame(hash('sha256','login-email|test@example.com'), $production);
        self::assertNotSame($production, AuthService::rateLimitBucket('login-email','test@example.com',$first));
        self::assertNotSame(AuthService::rateLimitBucket('login-email','test@example.com',$first), AuthService::rateLimitBucket('login-email','test@example.com',$second));
        self::assertSame(AuthService::rateLimitBucket('login-email','TEST@example.com',$first), AuthService::rateLimitBucket('login-email','test@example.com',$first));
    }

    public function testInvalidTestRunNamespaceIsRejectedBeforeWriting(): void
    {
        $this->expectException(RuntimeException::class);
        AuthService::rateLimitBucket('login-email','test@example.com','production');
    }

    public function testPendingFreezeFailsBeforeAnyConnection(): void
    {
        $directory = sys_get_temp_dir() . '/cinema-freeze-' . bin2hex(random_bytes(8));
        mkdir($directory);
        file_put_contents($directory . '/freeze.json', '{"status":"PENDING_APPROVAL"}');
        $target = ['host'=>'db.approved-main.supabase.co','port'=>5432,'database'=>'postgres','username'=>'postgres','password'=>'not-a-real-password','sslmode'=>'require'];
        $target['approved_target_hash'] = Database::targetFingerprint($target);
        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Schema Main chưa');
            SchemaState::assertFrozen(new Database($target,'test'),$directory);
        } finally {
            unlink($directory . '/freeze.json');
            rmdir($directory);
        }
    }
}
