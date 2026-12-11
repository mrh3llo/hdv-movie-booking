<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Services\ProvinceSyncService;
use App\Services\ReferenceSeeder;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ReferenceSeederTest extends TestCase
{
    private function catalog(): array
    {
        return ProvinceSyncService::loadFixture($GLOBALS['test_config']['paths']['province_fixture'])['data'];
    }

    public function testReferenceSeedUsesOneTransactionAndNeverSeedsUsersOrMovies(): void
    {
        $pdo = $this->createMock(PDO::class);
        $statement = $this->createMock(PDOStatement::class);
        $transaction = false;
        $queries = [];
        $pdo->method('inTransaction')->willReturnCallback(static function () use (&$transaction): bool { return $transaction; });
        $pdo->expects(self::once())->method('beginTransaction')->willReturnCallback(static function () use (&$transaction): bool { $transaction = true; return true; });
        $pdo->expects(self::exactly(2))->method('prepare')->willReturnCallback(static function (string $sql) use (&$queries,$statement): PDOStatement { $queries[]=$sql; return $statement; });
        $statement->expects(self::exactly(35))->method('execute')->willReturn(true);
        $statement->method('fetch')->willReturn(['inserted'=>false]);
        $statement->method('rowCount')->willReturn(0);
        $pdo->expects(self::once())->method('commit')->willReturn(true);
        $pdo->expects(self::never())->method('rollBack');
        self::assertSame(34,(new ReferenceSeeder($pdo))->run($this->catalog(),'fixture-unit')['total']);
        $sql=implode("\n",$queries);
        self::assertStringNotContainsString('INSERT INTO users',$sql);
        self::assertStringNotContainsString('INSERT INTO movies',$sql);
        self::assertStringNotContainsString('cinema_technologies',$sql);
    }

    public function testInvalidCatalogDoesNotStartWriting(): void
    {
        $pdo=$this->createMock(PDO::class);
        $pdo->expects(self::never())->method('beginTransaction');
        $pdo->expects(self::never())->method('prepare');
        $this->expectException(RuntimeException::class);
        (new ReferenceSeeder($pdo))->run([],'invalid');
    }

    public function testWriteFailureRollsBackWholeReferenceSeed(): void
    {
        $pdo=$this->createMock(PDO::class);
        $statement=$this->createMock(PDOStatement::class);
        $transaction=false;
        $pdo->method('inTransaction')->willReturnCallback(static function () use (&$transaction): bool { return $transaction; });
        $pdo->method('beginTransaction')->willReturnCallback(static function () use (&$transaction): bool { $transaction=true; return true; });
        $pdo->method('prepare')->willReturn($statement);
        $statement->method('execute')->willThrowException(new RuntimeException('Lỗi ghi mô phỏng'));
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);
        $pdo->expects(self::never())->method('commit');
        $this->expectExceptionMessage('Lỗi ghi mô phỏng');
        (new ReferenceSeeder($pdo))->run($this->catalog(),'fixture-unit');
    }
}
