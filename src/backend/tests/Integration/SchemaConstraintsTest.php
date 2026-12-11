<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use PDOException;
use App\Tests\Support\DatabaseTestCase;

final class SchemaConstraintsTest extends DatabaseTestCase
{
    public function testLowerEmailUniqueIsEnforced(): void
    {
        $suffix = $this->runId;

        $this->insert(
            'INSERT INTO users (email, password_hash, full_name) VALUES (:email, :hash, :name) RETURNING id',
            ['email' => 'Case' . $suffix . '@Example.com', 'hash' => 'x', 'name' => 'Case Test']
        );

        $this->savepoint('dup_email');

        try {
            $this->insert(
                'INSERT INTO users (email, password_hash, full_name) VALUES (:email, :hash, :name) RETURNING id',
                ['email' => 'case' . $suffix . '@example.com', 'hash' => 'x', 'name' => 'Case Test 2']
            );
            self::fail('Email khác hoa/thường phải bị chặn bởi unique index lower(email).');
        } catch (PDOException $exception) {
            $this->rollbackToSavepoint('dup_email');
            self::assertSame('23505', (string) $exception->getCode());
        }
    }

    public function testOverlappingScreeningIsRejectedByExclusionConstraint(): void
    {
        $fixtures = $this->createScreeningFixtures();

        $this->insert(
            "INSERT INTO screenings
                (movie_id, auditorium_id, starts_at, ends_at, blocked_until, base_price, format, status)
             VALUES
                (:movie, :auditorium, '2030-01-01 10:00:00+00', '2030-01-01 12:00:00+00',
                 '2030-01-01 12:15:00+00', 75000, '2D', 'OPEN')
             RETURNING id",
            ['movie' => $fixtures['movie'], 'auditorium' => $fixtures['auditorium']]
        );

        $this->savepoint('overlap');

        try {
            $this->insert(
                "INSERT INTO screenings
                    (movie_id, auditorium_id, starts_at, ends_at, blocked_until, base_price, format, status)
                 VALUES
                    (:movie, :auditorium, '2030-01-01 11:00:00+00', '2030-01-01 13:00:00+00',
                     '2030-01-01 13:15:00+00', 75000, '2D', 'OPEN')
                 RETURNING id",
                ['movie' => $fixtures['movie'], 'auditorium' => $fixtures['auditorium']]
            );
            self::fail('Suất chiếu chồng giờ trong cùng phòng phải bị từ chối.');
        } catch (PDOException $exception) {
            $this->rollbackToSavepoint('overlap');
            self::assertSame('23P01', (string) $exception->getCode());
        }
    }

    public function testCancelledScreeningDoesNotBlockOverlap(): void
    {
        $fixtures = $this->createScreeningFixtures();

        $this->insert(
            "INSERT INTO screenings
                (movie_id, auditorium_id, starts_at, ends_at, blocked_until, base_price, format, status)
             VALUES
                (:movie, :auditorium, '2030-02-01 10:00:00+00', '2030-02-01 12:00:00+00',
                 '2030-02-01 12:15:00+00', 75000, '2D', 'CANCELLED')
             RETURNING id",
            ['movie' => $fixtures['movie'], 'auditorium' => $fixtures['auditorium']]
        );

        $id = $this->insert(
            "INSERT INTO screenings
                (movie_id, auditorium_id, starts_at, ends_at, blocked_until, base_price, format, status)
             VALUES
                (:movie, :auditorium, '2030-02-01 11:00:00+00', '2030-02-01 13:00:00+00',
                 '2030-02-01 13:15:00+00', 75000, '2D', 'OPEN')
             RETURNING id",
            ['movie' => $fixtures['movie'], 'auditorium' => $fixtures['auditorium']]
        );

        self::assertNotSame('', $id);
    }

    public function testHeldSeatRequiresHoldReference(): void
    {
        $fixtures = $this->createScreeningFixtures();

        $screeningId = $this->insert(
            "INSERT INTO screenings
                (movie_id, auditorium_id, starts_at, ends_at, blocked_until, base_price, format, status)
             VALUES
                (:movie, :auditorium, '2030-03-01 10:00:00+00', '2030-03-01 12:00:00+00',
                 '2030-03-01 12:15:00+00', 75000, '2D', 'OPEN')
             RETURNING id",
            ['movie' => $fixtures['movie'], 'auditorium' => $fixtures['auditorium']]
        );

        $this->savepoint('held_check');

        try {
            $this->insert(
                "INSERT INTO screening_seats (screening_id, seat_id, price, status)
                 VALUES (:screening, :seat, 75000, 'HELD')",
                ['screening' => $screeningId, 'seat' => $fixtures['seat']]
            );
            self::fail('Ghế HELD thiếu hold_id/hold_expires_at phải bị CHECK từ chối.');
        } catch (PDOException $exception) {
            $this->rollbackToSavepoint('held_check');
            self::assertSame('23514', (string) $exception->getCode());
        }
    }

    /**
     * @return array{movie: string, auditorium: string, seat: string}
     */
    private function createScreeningFixtures(): array
    {
        $suffix = $this->runId;

        $provinceId = $this->insert(
            'INSERT INTO provinces (code, name) VALUES (:code, :name) RETURNING id',
            ['code' => 'P' . $suffix, 'name' => 'Tỉnh Test ' . $suffix]
        );

        $cinemaId = $this->insert(
            'INSERT INTO cinemas (province_id, name, slug, address) VALUES (:province, :name, :slug, :address) RETURNING id',
            [
                'province' => $provinceId,
                'name' => 'Rạp Test ' . $suffix,
                'slug' => 'rap-test-' . $suffix,
                'address' => 'Địa chỉ test',
            ]
        );

        $auditoriumId = $this->insert(
            'INSERT INTO auditoriums (cinema_id, name) VALUES (:cinema, :name) RETURNING id',
            ['cinema' => $cinemaId, 'name' => 'Phòng Test ' . $suffix]
        );

        $seatTypeId = $this->insert(
            'INSERT INTO seat_types (code, name, price_multiplier) VALUES (:code, :name, 1.00) RETURNING id',
            ['code' => 'T' . $suffix, 'name' => 'Loại test ' . $suffix]
        );

        $seatId = $this->insert(
            'INSERT INTO seats (auditorium_id, row_label, seat_number, seat_type_id)
             VALUES (:auditorium, :row, :number, :type) RETURNING id',
            ['auditorium' => $auditoriumId, 'row' => 'A', 'number' => 1, 'type' => $seatTypeId]
        );

        $movieId = $this->insert(
            'INSERT INTO movies (title, slug, duration_minutes, status, is_published)
             VALUES (:title, :slug, 100, :status, :published) RETURNING id',
            [
                'title' => 'Phim Test ' . $suffix,
                'slug' => 'phim-test-' . $suffix,
                'status' => 'NOW_SHOWING',
                'published' => 'true',
            ]
        );

        return ['movie' => $movieId, 'auditorium' => $auditoriumId, 'seat' => $seatId];
    }
}
