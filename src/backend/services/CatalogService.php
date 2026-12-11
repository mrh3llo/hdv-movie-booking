<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\ApiException;
use PDO;

final class CatalogService
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function movies(array $query): array
    {
        $page = max(1, (int) ($query['page'] ?? 1));
        $pageSize = min(100, max(1, (int) ($query['pageSize'] ?? 20)));
        $status = isset($query['status']) ? strtoupper((string) $query['status']) : null;
        $search = isset($query['search']) && trim((string) $query['search']) !== '' ? trim((string) $query['search']) : null;
        $genreId = isset($query['genreId']) ? (string) $query['genreId'] : null;

        $where = ['m.is_published = true'];
        $params = [];
        if ($status !== null && in_array($status, ['NOW_SHOWING', 'COMING_SOON', 'ENDED'], true)) {
            $where[] = 'm.status = :status';
            $params['status'] = $status;
        }
        if ($search !== null) {
            $where[] = '(m.title ILIKE :search OR m.synopsis ILIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if ($genreId !== null) {
            $where[] = 'EXISTS (SELECT 1 FROM movie_genres mg WHERE mg.movie_id = m.id AND mg.genre_id = :genreId)';
            $params['genreId'] = $genreId;
        }

        $sqlWhere = implode(' AND ', $where);
        $count = $this->pdo->prepare("SELECT COUNT(*) FROM movies m WHERE {$sqlWhere}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->pdo->prepare(
            "SELECT m.id, m.title, m.slug, m.synopsis, m.duration_minutes, m.release_date, m.age_rating,
                    m.language, m.format, m.director, m.cast_list, m.poster_url, m.trailer_url, m.status
             FROM movies m
             WHERE {$sqlWhere}
             ORDER BY m.release_date DESC NULLS LAST, m.title
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue('limit', $pageSize, PDO::PARAM_INT);
        $statement->bindValue('offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
        $statement->execute();
        $items = $statement->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => array_map([$this, 'movieSummary'], $items),
            'meta' => [
                'page' => $page,
                'pageSize' => $pageSize,
                'total' => $total,
                'totalPages' => (int) ceil($total / $pageSize),
            ],
        ];
    }

    public function movie(string $id): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, title, slug, synopsis, duration_minutes, release_date, age_rating, language,
                    format, director, cast_list, poster_url, trailer_url, status
             FROM movies WHERE id = :id AND is_published = true'
        );
        $statement->execute(['id' => $id]);
        $movie = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($movie)) {
            throw ApiException::notFound('Không tìm thấy phim.');
        }

        $genres = $this->pdo->prepare(
            'SELECT g.id, g.name, g.slug FROM genres g
             JOIN movie_genres mg ON mg.genre_id = g.id
             WHERE mg.movie_id = :id ORDER BY g.name'
        );
        $genres->execute(['id' => $id]);

        $result = $this->movieSummary($movie);
        $result['genres'] = $genres->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    }

    public function genres(): array
    {
        $statement = $this->pdo->query('SELECT id, name, slug FROM genres ORDER BY name');
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function provinces(): array
    {
        $statement = $this->pdo->query(
            'SELECT id, code, external_code, name, division_type, is_active
             FROM provinces WHERE is_active = true ORDER BY name'
        );
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cinemas(array $query): array
    {
        $provinceId = isset($query['provinceId']) ? (string) $query['provinceId'] : null;
        $where = 'c.is_active = true';
        $params = [];
        if ($provinceId !== null) {
            $where .= ' AND c.province_id = :provinceId';
            $params['provinceId'] = $provinceId;
        }
        $statement = $this->pdo->prepare(
            "SELECT c.id, c.name, c.slug, c.address, c.phone, c.description,
                    c.province_id, p.name AS province_name
             FROM cinemas c JOIN provinces p ON p.id = c.province_id
             WHERE {$where} ORDER BY c.name"
        );
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cinema(string $id): array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.id, c.name, c.slug, c.address, c.phone, c.description,
                    c.province_id, p.name AS province_name
             FROM cinemas c JOIN provinces p ON p.id = c.province_id
             WHERE c.id = :id AND c.is_active = true'
        );
        $statement->execute(['id' => $id]);
        $cinema = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($cinema)) {
            throw ApiException::notFound('Không tìm thấy rạp.');
        }

        $auditoriums = $this->pdo->prepare(
            'SELECT id, name, is_active FROM auditoriums
             WHERE cinema_id = :id AND is_active = true ORDER BY name'
        );
        $auditoriums->execute(['id' => $id]);
        $cinema['auditoriums'] = $auditoriums->fetchAll(PDO::FETCH_ASSOC);

        $policies = $this->pdo->prepare(
            'SELECT id, slug, title, category, content
             FROM cinema_policies
             WHERE is_published = true AND (cinema_id = :id OR cinema_id IS NULL)
             ORDER BY title'
        );
        $policies->execute(['id' => $id]);
        $cinema['policies'] = $policies->fetchAll(PDO::FETCH_ASSOC);
        return $cinema;
    }

    public function screenings(array $query): array
    {
        $movieId = isset($query['movieId']) ? (string) $query['movieId'] : null;
        $cinemaId = isset($query['cinemaId']) ? (string) $query['cinemaId'] : null;
        $date = isset($query['date']) ? (string) $query['date'] : null;
        $where = ['s.status = \'OPEN\'', 'm.is_published = true', 'c.is_active = true', 's.starts_at >= now()'];
        $params = [];
        if ($movieId !== null) {
            $where[] = 's.movie_id = :movieId';
            $params['movieId'] = $movieId;
        }
        if ($cinemaId !== null) {
            $where[] = 'a.cinema_id = :cinemaId';
            $params['cinemaId'] = $cinemaId;
        }
        if ($date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $where[] = 's.starts_at::date = CAST(:date AS date)';
            $params['date'] = $date;
        }
        $statement = $this->pdo->prepare(
            'SELECT s.id, s.starts_at, s.ends_at, s.format, s.base_price, s.status,
                    m.id AS movie_id, m.title AS movie_title, m.poster_url,
                    c.id AS cinema_id, c.name AS cinema_name,
                    a.id AS auditorium_id, a.name AS auditorium_name
             FROM screenings s
             JOIN movies m ON m.id = s.movie_id
             JOIN auditoriums a ON a.id = s.auditorium_id
             JOIN cinemas c ON c.id = a.cinema_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY s.starts_at, c.name, m.title'
        );
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function screeningSeats(string $id): array
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec(
                "UPDATE screening_seats SET status='AVAILABLE', hold_id=NULL, hold_expires_at=NULL, updated_at=now()
                 WHERE status='HELD' AND hold_expires_at <= now()"
            );

            $statement = $this->pdo->prepare(
                'SELECT s.id, s.starts_at, s.ends_at, s.format, s.base_price,
                        m.title AS movie_title, c.name AS cinema_name, a.name AS auditorium_name
                 FROM screenings s
                 JOIN movies m ON m.id = s.movie_id
                 JOIN auditoriums a ON a.id = s.auditorium_id
                 JOIN cinemas c ON c.id = a.cinema_id
                 WHERE s.id = :id'
            );
            $statement->execute(['id' => $id]);
            $screening = $statement->fetch(PDO::FETCH_ASSOC);
            if (!is_array($screening)) {
                throw ApiException::notFound('Không tìm thấy suất chiếu.');
            }

            $seats = $this->pdo->prepare(
                'SELECT ss.seat_id, se.row_label, se.seat_number, st.code AS seat_type,
                        ss.price, ss.status,
                        CASE WHEN ss.status=\'HELD\' AND ss.hold_expires_at > now() THEN true ELSE false END AS held
                 FROM screening_seats ss
                 JOIN seats se ON se.id = ss.seat_id
                 JOIN seat_types st ON st.id = se.seat_type_id
                 WHERE ss.screening_id = :id
                 ORDER BY se.row_label, se.seat_number'
            );
            $seats->execute(['id' => $id]);
            $screening['seats'] = $seats->fetchAll(PDO::FETCH_ASSOC);
            $this->pdo->commit();
            return $screening;
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    private function movieSummary(array $movie): array
    {
        return [
            'id' => $movie['id'],
            'title' => $movie['title'],
            'slug' => $movie['slug'],
            'synopsis' => $movie['synopsis'],
            'durationMinutes' => (int) $movie['duration_minutes'],
            'releaseDate' => $movie['release_date'],
            'ageRating' => $movie['age_rating'],
            'language' => $movie['language'],
            'format' => $movie['format'],
            'director' => $movie['director'],
            'cast' => $movie['cast_list'],
            'posterUrl' => $movie['poster_url'],
            'trailerUrl' => $movie['trailer_url'],
            'status' => $movie['status'],
        ];
    }
}
