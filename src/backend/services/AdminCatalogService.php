<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\ApiException;
use PDO;
use PDOException;

final class AdminCatalogService
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function genres(array $input, string $method, ?string $id = null): array
    {
        if ($method === 'GET') {
            return $this->pdo->query('SELECT id,name,slug FROM genres ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
        }
        if ($method === 'DELETE') {
            $this->pdo->prepare('DELETE FROM genres WHERE id=:id')->execute(['id' => $id]);
            return ['id' => $id];
        }
        $name = trim((string) ($input['name'] ?? ''));
        $slug = trim((string) ($input['slug'] ?? ''));
        if ($name === '' || $slug === '') {
            throw ApiException::badRequest('Tên và slug thể loại là bắt buộc.');
        }
        if ($method === 'POST') {
            $statement = $this->pdo->prepare(
                'INSERT INTO genres(name,slug) VALUES (:name,:slug) RETURNING id,name,slug'
            );
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE genres SET name=:name,slug=:slug WHERE id=:id RETURNING id,name,slug'
            );
        }
        $statement->execute(['name' => $name, 'slug' => $slug, 'id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            throw ApiException::notFound('Không tìm thấy thể loại.');
        }
        return $row;
    }

    public function movies(array $input, string $method, ?string $id = null): array
    {
        if ($method === 'GET') {
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $pageSize = min(100, max(1, (int) ($_GET['pageSize'] ?? 20)));
            $count = (int) $this->pdo->query('SELECT COUNT(*) FROM movies')->fetchColumn();
            $statement = $this->pdo->prepare(
                'SELECT * FROM movies ORDER BY created_at DESC LIMIT :limit OFFSET :offset'
            );
            $statement->bindValue('limit', $pageSize, PDO::PARAM_INT);
            $statement->bindValue('offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
            $statement->execute();
            return ['items' => $statement->fetchAll(PDO::FETCH_ASSOC), 'meta' => [
                'page' => $page, 'pageSize' => $pageSize, 'total' => $count,
                'totalPages' => (int) ceil($count / $pageSize),
            ]];
        }
        if ($method === 'DELETE') {
            $this->pdo->prepare('UPDATE movies SET is_published=false,status=\'ENDED\',updated_at=now() WHERE id=:id')
                ->execute(['id' => $id]);
            return ['id' => $id];
        }

        $title = trim((string) ($input['title'] ?? ''));
        $slug = trim((string) ($input['slug'] ?? ''));
        $duration = (int) ($input['durationMinutes'] ?? 0);
        if ($title === '' || $slug === '' || $duration < 1) {
            throw ApiException::badRequest('Tên, slug và thời lượng phim là bắt buộc.');
        }
        $status = (string) ($input['status'] ?? 'COMING_SOON');
        if (!in_array($status, ['COMING_SOON', 'NOW_SHOWING', 'ENDED'], true)) {
            throw ApiException::badRequest('Trạng thái phim không hợp lệ.');
        }
        $params = [
            'title' => $title,
            'slug' => $slug,
            'synopsis' => $input['synopsis'] ?? null,
            'duration' => $duration,
            'release_date' => $input['releaseDate'] ?? null,
            'age_rating' => $input['ageRating'] ?? null,
            'language' => $input['language'] ?? null,
            'format' => $input['format'] ?? null,
            'director' => $input['director'] ?? null,
            'cast_list' => $input['cast'] ?? null,
            'poster_url' => $input['posterUrl'] ?? null,
            'trailer_url' => $input['trailerUrl'] ?? null,
            'status' => $status,
            'published' => (bool) ($input['isPublished'] ?? false),
        ];
        try {
            if ($method === 'POST') {
                $statement = $this->pdo->prepare(
                    'INSERT INTO movies(title,slug,synopsis,duration_minutes,release_date,age_rating,language,format,
                     director,cast_list,poster_url,trailer_url,status,is_published)
                     VALUES (:title,:slug,:synopsis,:duration,:release_date,:age_rating,:language,:format,
                     :director,:cast_list,:poster_url,:trailer_url,:status,:published)
                     RETURNING id,title,slug,status,is_published'
                );
            } else {
                $statement = $this->pdo->prepare(
                    'UPDATE movies SET title=:title,slug=:slug,synopsis=:synopsis,duration_minutes=:duration,
                     release_date=:release_date,age_rating=:age_rating,language=:language,format=:format,
                     director=:director,cast_list=:cast_list,poster_url=:poster_url,trailer_url=:trailer_url,
                     status=:status,is_published=:published,updated_at=now()
                     WHERE id=:id
                     RETURNING id,title,slug,status,is_published'
                );
                $params['id'] = $id;
            }
            $statement->execute($params);
            $row = $statement->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                throw ApiException::notFound('Không tìm thấy phim.');
            }
            return $row;
        } catch (PDOException $exception) {
            if (($exception->getCode() ?? '') === '23505') {
                throw ApiException::conflict('Tên slug hoặc dữ liệu duy nhất đã tồn tại.');
            }
            throw $exception;
        }
    }

    public function cinemas(array $input, string $method, ?string $id = null): array
    {
        if ($method === 'GET') {
            return $this->pdo->query(
                'SELECT c.*,p.name AS province_name FROM cinemas c
                 JOIN provinces p ON p.id=c.province_id ORDER BY c.name'
            )->fetchAll(PDO::FETCH_ASSOC);
        }
        if ($method === 'DELETE') {
            $this->pdo->prepare('UPDATE cinemas SET is_active=false,updated_at=now() WHERE id=:id')
                ->execute(['id' => $id]);
            return ['id' => $id];
        }
        $provinceId = trim((string) ($input['provinceId'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        $slug = trim((string) ($input['slug'] ?? ''));
        $address = trim((string) ($input['address'] ?? ''));
        if ($provinceId === '' || $name === '' || $slug === '' || $address === '') {
            throw ApiException::badRequest('Tỉnh, tên, slug và địa chỉ rạp là bắt buộc.');
        }
        $params = [
            'province_id' => $provinceId, 'name' => $name, 'slug' => $slug,
            'address' => $address, 'phone' => $input['phone'] ?? null,
            'description' => $input['description'] ?? null,
            'active' => (bool) ($input['isActive'] ?? true),
        ];
        if ($method === 'POST') {
            $statement = $this->pdo->prepare(
                'INSERT INTO cinemas(province_id,name,slug,address,phone,description,is_active)
                 VALUES (:province_id,:name,:slug,:address,:phone,:description,:active)
                 RETURNING id,name,slug,is_active'
            );
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE cinemas SET province_id=:province_id,name=:name,slug=:slug,address=:address,
                 phone=:phone,description=:description,is_active=:active,updated_at=now()
                 WHERE id=:id RETURNING id,name,slug,is_active'
            );
            $params['id'] = $id;
        }
        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            throw ApiException::notFound('Không tìm thấy rạp.');
        }
        return $row;
    }

    public function auditoriums(array $input, string $method, ?string $id = null): array
    {
        if ($method === 'GET') {
            $cinemaId = $_GET['cinemaId'] ?? null;
            $sql = 'SELECT id,cinema_id,name,is_active FROM auditoriums';
            $params = [];
            if (is_string($cinemaId) && $cinemaId !== '') {
                $sql .= ' WHERE cinema_id=:cinema_id';
                $params['cinema_id'] = $cinemaId;
            }
            $statement = $this->pdo->prepare($sql . ' ORDER BY name');
            $statement->execute($params);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        }
        if ($method === 'DELETE') {
            $this->pdo->prepare('UPDATE auditoriums SET is_active=false,updated_at=now() WHERE id=:id')
                ->execute(['id' => $id]);
            return ['id' => $id];
        }
        $cinemaId = trim((string) ($input['cinemaId'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        if ($cinemaId === '' || $name === '') {
            throw ApiException::badRequest('Rạp và tên phòng chiếu là bắt buộc.');
        }
        $params = ['cinema_id' => $cinemaId, 'name' => $name, 'active' => (bool) ($input['isActive'] ?? true)];
        if ($method === 'POST') {
            $statement = $this->pdo->prepare(
                'INSERT INTO auditoriums(cinema_id,name,is_active) VALUES (:cinema_id,:name,:active)
                 RETURNING id,cinema_id,name,is_active'
            );
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE auditoriums SET cinema_id=:cinema_id,name=:name,is_active=:active,updated_at=now()
                 WHERE id=:id RETURNING id,cinema_id,name,is_active'
            );
            $params['id'] = $id;
        }
        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            throw ApiException::notFound('Không tìm thấy phòng chiếu.');
        }
        return $row;
    }

    public function seats(array $input, string $method, ?string $id = null): array
    {
        if ($method === 'GET') {
            $auditoriumId = $_GET['auditoriumId'] ?? null;
            $sql = 'SELECT s.*,st.code AS seat_type_code FROM seats s
                    JOIN seat_types st ON st.id=s.seat_type_id';
            $params = [];
            if (is_string($auditoriumId) && $auditoriumId !== '') {
                $sql .= ' WHERE s.auditorium_id=:auditorium_id';
                $params['auditorium_id'] = $auditoriumId;
            }
            $statement = $this->pdo->prepare($sql . ' ORDER BY s.row_label,s.seat_number');
            $statement->execute($params);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        }
        if ($method === 'DELETE') {
            $this->pdo->prepare('UPDATE seats SET is_active=false WHERE id=:id')->execute(['id' => $id]);
            return ['id' => $id];
        }
        $auditoriumId = trim((string) ($input['auditoriumId'] ?? ''));
        $seatTypeId = trim((string) ($input['seatTypeId'] ?? ''));
        $rowLabel = strtoupper(trim((string) ($input['rowLabel'] ?? '')));
        $seatNumber = (int) ($input['seatNumber'] ?? 0);
        if ($auditoriumId === '' || $seatTypeId === '' || !preg_match('/^[A-Z]{1,2}$/', $rowLabel) || $seatNumber < 1) {
            throw ApiException::badRequest('Thông tin ghế không hợp lệ.');
        }
        $params = [
            'auditorium_id' => $auditoriumId, 'row_label' => $rowLabel,
            'seat_number' => $seatNumber, 'seat_type_id' => $seatTypeId,
            'active' => (bool) ($input['isActive'] ?? true),
        ];
        try {
            if ($method === 'POST') {
                $statement = $this->pdo->prepare(
                    'INSERT INTO seats(auditorium_id,row_label,seat_number,seat_type_id,is_active)
                     VALUES (:auditorium_id,:row_label,:seat_number,:seat_type_id,:active)
                     RETURNING id,auditorium_id,row_label,seat_number,seat_type_id,is_active'
                );
            } else {
                $statement = $this->pdo->prepare(
                    'UPDATE seats SET auditorium_id=:auditorium_id,row_label=:row_label,seat_number=:seat_number,
                     seat_type_id=:seat_type_id,is_active=:active WHERE id=:id
                     RETURNING id,auditorium_id,row_label,seat_number,seat_type_id,is_active'
                );
                $params['id'] = $id;
            }
            $statement->execute($params);
            $row = $statement->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                throw ApiException::notFound('Không tìm thấy ghế.');
            }
            return $row;
        } catch (PDOException $exception) {
            if (($exception->getCode() ?? '') === '23505') {
                throw ApiException::conflict('Ghế đã tồn tại trong phòng này.');
            }
            throw $exception;
        }
    }

    public function screenings(array $input, string $method, ?string $id = null): array
    {
        if ($method === 'GET') {
            $statement = $this->pdo->query(
                'SELECT s.*,m.title AS movie_title,a.name AS auditorium_name
                 FROM screenings s JOIN movies m ON m.id=s.movie_id
                 JOIN auditoriums a ON a.id=s.auditorium_id
                 ORDER BY s.starts_at DESC'
            );
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        }
        if ($method === 'DELETE') {
            $this->pdo->prepare("UPDATE screenings SET status='CANCELLED',updated_at=now() WHERE id=:id")
                ->execute(['id' => $id]);
            return ['id' => $id];
        }
        $movieId = trim((string) ($input['movieId'] ?? ''));
        $auditoriumId = trim((string) ($input['auditoriumId'] ?? ''));
        $startsAt = trim((string) ($input['startsAt'] ?? ''));
        $basePrice = (int) ($input['basePrice'] ?? 0);
        $format = (string) ($input['format'] ?? '2D');
        if ($movieId === '' || $auditoriumId === '' || $startsAt === '' || $basePrice < 1) {
            throw ApiException::badRequest('Phim, phòng, giờ chiếu và giá cơ bản là bắt buộc.');
        }
        $duration = $this->pdo->prepare('SELECT duration_minutes FROM movies WHERE id=:id');
        $duration->execute(['id' => $movieId]);
        $minutes = (int) $duration->fetchColumn();
        if ($minutes < 1) {
            throw ApiException::notFound('Không tìm thấy phim.');
        }
        $cleaning = max(0, min(60, (int) ($input['cleaningMinutes'] ?? 15)));
        $start = new \DateTimeImmutable($startsAt);
        $ends = $start->modify("+{$minutes} minutes");
        $blocked = $ends->modify("+{$cleaning} minutes");
        $status = (string) ($input['status'] ?? 'OPEN');
        if (!in_array($status, ['DRAFT', 'OPEN', 'CLOSED', 'CANCELLED', 'COMPLETED'], true)) {
            throw ApiException::badRequest('Trạng thái suất chiếu không hợp lệ.');
        }
        try {
            $this->pdo->beginTransaction();
            if ($method === 'POST') {
                $statement = $this->pdo->prepare(
                    'INSERT INTO screenings(movie_id,auditorium_id,starts_at,ends_at,blocked_until,
                     cleaning_minutes,base_price,format,status)
                     VALUES (:movie_id,:auditorium_id,:starts_at,:ends_at,:blocked_until,
                     :cleaning,:base_price,:format,:status)
                     RETURNING id'
                );
            } else {
                $statement = $this->pdo->prepare(
                    'UPDATE screenings SET movie_id=:movie_id,auditorium_id=:auditorium_id,
                     starts_at=:starts_at,ends_at=:ends_at,blocked_until=:blocked_until,
                     cleaning_minutes=:cleaning,base_price=:base_price,format=:format,status=:status,
                     updated_at=now()
                     WHERE id=:id AND status NOT IN (\'CANCELLED\',\'COMPLETED\')
                     RETURNING id'
                );
            }
            $params = [
                'movie_id' => $movieId, 'auditorium_id' => $auditoriumId,
                'starts_at' => $start->format('Y-m-d H:i:sP'), 'ends_at' => $ends->format('Y-m-d H:i:sP'),
                'blocked_until' => $blocked->format('Y-m-d H:i:sP'), 'cleaning' => $cleaning,
                'base_price' => $basePrice, 'format' => $format, 'status' => $status,
            ];
            if ($method !== 'POST') {
                $params['id'] = $id;
            }
            $statement->execute($params);
            $screeningId = $statement->fetchColumn();
            if ($screeningId === false) {
                throw ApiException::conflict('Không thể sửa suất chiếu đã bán hoặc đã kết thúc.');
            }
            if ($method === 'POST') {
                $seats = $this->pdo->prepare(
                    'SELECT s.id,st.price_multiplier
                     FROM seats s JOIN seat_types st ON st.id=s.seat_type_id
                     WHERE s.auditorium_id=:auditorium_id AND s.is_active=true'
                );
                $seats->execute(['auditorium_id' => $auditoriumId]);
                foreach ($seats->fetchAll(PDO::FETCH_ASSOC) as $seat) {
                    $price = (int) round($basePrice * (float) $seat['price_multiplier']);
                    $this->pdo->prepare(
                        'INSERT INTO screening_seats(screening_id,seat_id,price,status)
                         VALUES (:screening_id,:seat_id,:price,\'AVAILABLE\')'
                    )->execute(['screening_id' => $screeningId, 'seat_id' => $seat['id'], 'price' => $price]);
                }
            }
            $this->pdo->commit();
            return ['id' => (string) $screeningId];
        } catch (PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($exception->getCode() === '23P01') {
                throw ApiException::conflict('Suất chiếu trùng lịch với suất hoặc thời gian dọn phòng của phòng.');
            }
            throw $exception;
        }
    }

    public function seatTypes(array $input, string $method, ?string $id = null): array
    {
        if ($method === 'GET') {
            return $this->pdo->query(
                'SELECT id,code,name,price_multiplier FROM seat_types ORDER BY code'
            )->fetchAll(PDO::FETCH_ASSOC);
        }
        if ($method === 'DELETE') {
            throw ApiException::conflict('Không xóa loại ghế đang được tham chiếu.');
        }
        $code = strtoupper(trim((string) ($input['code'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        $multiplier = (float) ($input['priceMultiplier'] ?? 1);
        if ($code === '' || $name === '' || $multiplier <= 0) {
            throw ApiException::badRequest('Thông tin loại ghế không hợp lệ.');
        }
        $params = ['code' => $code, 'name' => $name, 'multiplier' => $multiplier];
        if ($method === 'POST') {
            $statement = $this->pdo->prepare(
                'INSERT INTO seat_types(code,name,price_multiplier)
                 VALUES (:code,:name,:multiplier) RETURNING id,code,name,price_multiplier'
            );
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE seat_types SET code=:code,name=:name,price_multiplier=:multiplier
                 WHERE id=:id RETURNING id,code,name,price_multiplier'
            );
            $params['id'] = $id;
        }
        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            throw ApiException::notFound('Không tìm thấy loại ghế.');
        }
        return $row;
    }

    public function policies(array $input, string $method, ?string $id = null): array
    {
        if ($method === 'GET') {
            return $this->pdo->query(
                'SELECT id,cinema_id,slug,title,category,content,is_published,published_at
                 FROM cinema_policies ORDER BY title'
            )->fetchAll(PDO::FETCH_ASSOC);
        }
        if ($method === 'DELETE') {
            $this->pdo->prepare('UPDATE cinema_policies SET is_published=false,updated_at=now() WHERE id=:id')
                ->execute(['id' => $id]);
            return ['id' => $id];
        }
        $slug = trim((string) ($input['slug'] ?? ''));
        $title = trim((string) ($input['title'] ?? ''));
        $category = (string) ($input['category'] ?? 'GENERAL');
        $content = trim((string) ($input['content'] ?? ''));
        if ($slug === '' || $title === '' || $content === '') {
            throw ApiException::badRequest('Slug, tiêu đề và nội dung quy định là bắt buộc.');
        }
        if (!in_array($category, ['GENERAL', 'AGE_RATING', 'TICKET_CHANGE', 'ROOM_RULES'], true)) {
            throw ApiException::badRequest('Loại quy định không hợp lệ.');
        }
        $published = (bool) ($input['isPublished'] ?? false);
        $params = [
            'cinema_id' => $input['cinemaId'] ?? null, 'slug' => $slug, 'title' => $title,
            'category' => $category, 'content' => $content, 'published' => $published,
            'published_at' => $published ? gmdate('Y-m-d H:i:sP') : null,
        ];
        if ($method === 'POST') {
            $statement = $this->pdo->prepare(
                'INSERT INTO cinema_policies(cinema_id,slug,title,category,content,is_published,published_at)
                 VALUES (:cinema_id,:slug,:title,:category,:content,:published,:published_at)
                 RETURNING id,slug,title,is_published'
            );
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE cinema_policies SET cinema_id=:cinema_id,slug=:slug,title=:title,category=:category,
                 content=:content,is_published=:published,published_at=:published_at,updated_at=now()
                 WHERE id=:id RETURNING id,slug,title,is_published'
            );
            $params['id'] = $id;
        }
        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            throw ApiException::notFound('Không tìm thấy quy định.');
        }
        return $row;
    }
}
