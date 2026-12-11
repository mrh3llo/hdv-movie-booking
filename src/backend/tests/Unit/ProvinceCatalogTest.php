<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Services\ProvinceSyncService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ProvinceCatalogTest extends TestCase
{
    private function records(): array
    {
        return ProvinceSyncService::loadFixture($GLOBALS['test_config']['paths']['province_fixture'])['data'];
    }

    public function testSnapshotHas34UniqueProvincesAndExplicitLegacyCodes(): void
    {
        $rows = ProvinceSyncService::validate($this->records());
        self::assertCount(34, $rows);
        $names = array_column($rows, 'name', 'externalCode');
        self::assertSame('Thành phố Hà Nội', $names['1']);
        self::assertSame('Thành phố Hồ Chí Minh', $names['79']);
        self::assertSame('Thành phố Đà Nẵng', $names['48']);
    }

    public static function invalidCases(): array
    {
        return [['missing'], ['duplicate'], ['code'], ['name'], ['type'], ['codename'], ['phone'], ['object']];
    }

    #[DataProvider('invalidCases')]
    public function testRejectsInvalidCatalog(string $case): void
    {
        $rows = $this->records();
        switch ($case) {
            case 'missing': array_pop($rows); break;
            case 'duplicate': $rows[1] = $rows[0]; break;
            case 'code': $rows[0]['code'] = 1.5; break;
            case 'name': $rows[0]['name'] = []; break;
            case 'type': $rows[0]['divisionType'] = 'huyện'; break;
            case 'codename': $rows[0]['codename'] = ''; break;
            case 'phone': $rows[0]['phoneCode'] = 1.5; break;
            case 'object': $rows = ['data' => $rows]; break;
        }
        $this->expectException(RuntimeException::class);
        ProvinceSyncService::validate($rows);
    }

    public static function upstreamFailures(): array
    {
        return [[503, 'unavailable'], [200, '{'], [200, '{"data":[]}']];
    }

    #[DataProvider('upstreamFailures')]
    public function testRejectsHttpAndJsonFailures(int $status, string $body): void
    {
        $this->expectException(RuntimeException::class);
        ProvinceSyncService::fetchFromApi(1, static fn (): array => [$status, $body]);
    }

    public function testTimeoutPropagatesBeforeAnyDatabaseWrite(): void
    {
        $this->expectExceptionMessage('Hết thời gian');
        ProvinceSyncService::fetchFromApi(1, static function (): never {
            throw new RuntimeException('Hết thời gian');
        });
    }
}
