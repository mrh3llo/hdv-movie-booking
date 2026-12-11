<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Tests\Support\DatabaseTestCase;

final class DemoSeederTest extends DatabaseTestCase
{
    public function testCatalogHas34SynchronizedUnitsWithoutChangingExistingRows(): void
    {
        self::assertSame(34, (int) $this->pdo->query('SELECT count(*) FROM provinces WHERE is_active AND external_code IS NOT NULL')->fetchColumn());
        self::assertSame(0, (int) $this->pdo->query('SELECT count(*) FROM provinces WHERE is_active AND external_code IS NOT NULL AND (source IS NULL OR synced_at IS NULL)')->fetchColumn());
    }

    public function testSeedRelationshipsHaveNoOrphans(): void
    {
        self::assertSame(0, (int) $this->pdo->query('SELECT count(*) FROM cinemas c LEFT JOIN provinces p ON p.id=c.province_id WHERE p.id IS NULL')->fetchColumn());
        self::assertSame(0, (int) $this->pdo->query('SELECT count(*) FROM seats s LEFT JOIN auditoriums a ON a.id=s.auditorium_id WHERE a.id IS NULL')->fetchColumn());
        self::assertSame(0, (int) $this->pdo->query('SELECT count(*) FROM movies WHERE poster_url IS NOT NULL AND poster_url NOT LIKE \'https://%\'')->fetchColumn());
    }
}
