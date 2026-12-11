<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Seed dữ liệu giả lập, chạy lại được (idempotent).
 * Mọi tên phim/rạp/tài khoản đều là hư cấu, không dùng dữ liệu cá nhân thật.
 */
final class DemoSeeder
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $demoPassword,
        private readonly ?string $provinceFixturePath = null
    ) {
    }

    /**
     * @return array<string, int> số hàng của các bảng chính sau khi seed
     */
    public function run(): array
    {
        $provinceIds = $this->seedProvinces();
        $seatTypeIds = $this->seedSeatTypes();
        $cinemaIds = $this->seedCinemas($provinceIds);
        $auditoriums = $this->seedAuditoriums($cinemaIds);
        $this->seedSeats($auditoriums, $seatTypeIds);
        $genreIds = $this->seedGenres();
        $movies = $this->seedMovies($genreIds);
        $this->seedScreenings($movies, $auditoriums);
        $this->seedUsers();
        $this->seedPolicies();

        $counts = [];
        foreach ([
            'provinces',
            'cinemas',
            'auditoriums',
            'seats',
            'seat_types',
            'genres',
            'movies',
            'screenings',
            'screening_seats',
            'users',
            'cinema_policies',
        ] as $table) {
            $counts[$table] = (int) $this->pdo->query('SELECT count(*) FROM ' . $table)->fetchColumn();
        }

        return $counts;
    }

    /**
     * Đồng bộ danh mục tỉnh/thành từ snapshot API v2 rồi tra id theo mã hành chính.
     * Không chèn tên tỉnh/thành hardcode trong seeder.
     *
     * @return array<string, string> legacy key (HCM/HN/DN) => id
     */
    private function seedProvinces(): array
    {
        $fixture = $this->provinceFixturePath
            ?? dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'fixtures' . DIRECTORY_SEPARATOR . 'provinces-v2-2026-12-11.json';

        (new ProvinceSyncService($this->pdo))->syncFromFixture($fixture);

        $legacyByExternal = ['79' => 'HCM', '1' => 'HN', '48' => 'DN'];
        $statement = $this->pdo->query(
            "SELECT external_code, id FROM provinces WHERE external_code IN ('79', '1', '48')"
        );

        $ids = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $legacy = $legacyByExternal[(string) $row['external_code']] ?? null;
            if ($legacy !== null) {
                $ids[$legacy] = (string) $row['id'];
            }
        }

        foreach (['HCM', 'HN', 'DN'] as $legacy) {
            if (!isset($ids[$legacy])) {
                throw new \RuntimeException('Thiếu tỉnh/thành demo sau đồng bộ: ' . $legacy);
            }
        }

        return $ids;
    }

    /**
     * @return array<string, string> code => id
     */
    private function seedSeatTypes(): array
    {
        $rows = [
            ['STANDARD', 'Ghế thường', 1.00],
            ['VIP', 'Ghế VIP', 1.30],
            ['COUPLE', 'Ghế đôi', 1.80],
        ];

        $ids = [];
        foreach ($rows as [$code, $name, $multiplier]) {
            $ids[$code] = $this->ensureId(
                'INSERT INTO seat_types (code, name, price_multiplier)
                 VALUES (:code, :name, :multiplier)
                 ON CONFLICT (code) DO NOTHING RETURNING id',
                ['code' => $code, 'name' => $name, 'multiplier' => $multiplier],
                'SELECT id FROM seat_types WHERE code = :code',
                ['code' => $code]
            );
        }

        return $ids;
    }

    /**
     * @param array<string, string> $provinceIds
     * @return array<string, string> slug => id
     */
    private function seedCinemas(array $provinceIds): array
    {
        $rows = [
            ['cinema-demo-sai-gon', 'Cinema Demo Sài Gòn', 'HCM', '123 Đường Demo, Quận 1, TP. Hồ Chí Minh', '0280000001'],
            ['cinema-demo-ha-noi', 'Cinema Demo Hà Nội', 'HN', '45 Phố Demo, Quận Hoàn Kiếm, Hà Nội', '0240000001'],
            ['cinema-demo-da-nang', 'Cinema Demo Đà Nẵng', 'DN', '78 Đường Demo, Quận Hải Châu, Đà Nẵng', '0236000001'],
        ];

        $ids = [];
        foreach ($rows as [$slug, $name, $provinceCode, $address, $phone]) {
            $ids[$slug] = $this->ensureId(
                'INSERT INTO cinemas (province_id, name, slug, address, phone, description, is_active)
                 VALUES (:province_id, :name, :slug, :address, :phone, :description, true)
                 ON CONFLICT (slug) DO NOTHING RETURNING id',
                [
                    'province_id' => $provinceIds[$provinceCode],
                    'name' => $name,
                    'slug' => $slug,
                    'address' => $address,
                    'phone' => $phone,
                    'description' => 'Rạp hư cấu dùng cho dữ liệu demo của đồ án.',
                ],
                'SELECT id FROM cinemas WHERE slug = :slug',
                ['slug' => $slug]
            );
        }

        return $ids;
    }

    /**
     * @param array<string, string> $cinemaIds
     * @return list<array{id: string, name: string, format: string}>
     */
    private function seedAuditoriums(array $cinemaIds): array
    {
        $result = [];
        foreach ($cinemaIds as $cinemaId) {
            foreach ([['Phòng 1', '2D'], ['Phòng 2', '3D']] as [$name, $format]) {
                $id = $this->ensureId(
                    'INSERT INTO auditoriums (cinema_id, name, is_active)
                     VALUES (:cinema_id, :name, true)
                     ON CONFLICT (cinema_id, name) DO NOTHING RETURNING id',
                    ['cinema_id' => $cinemaId, 'name' => $name],
                    'SELECT id FROM auditoriums WHERE cinema_id = :cinema_id AND name = :name',
                    ['cinema_id' => $cinemaId, 'name' => $name]
                );
                $result[] = ['id' => $id, 'name' => $name, 'format' => $format];
            }
        }

        return $result;
    }

    /**
     * @param list<array{id: string, name: string, format: string}> $auditoriums
     * @param array<string, string> $seatTypeIds
     */
    private function seedSeats(array $auditoriums, array $seatTypeIds): void
    {
        $rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        $types = [
            'A' => 'STANDARD',
            'B' => 'STANDARD',
            'C' => 'STANDARD',
            'D' => 'STANDARD',
            'E' => 'STANDARD',
            'F' => 'STANDARD',
            'G' => 'VIP',
            'H' => 'COUPLE',
        ];

        $statement = $this->pdo->prepare(
            'INSERT INTO seats (auditorium_id, row_label, seat_number, seat_type_id, is_active)
             VALUES (:auditorium_id, :row_label, :seat_number, :seat_type_id, true)
             ON CONFLICT (auditorium_id, row_label, seat_number) DO NOTHING'
        );

        foreach ($auditoriums as $auditorium) {
            foreach ($rows as $row) {
                for ($number = 1; $number <= 12; $number++) {
                    $statement->execute([
                        'auditorium_id' => $auditorium['id'],
                        'row_label' => $row,
                        'seat_number' => $number,
                        'seat_type_id' => $seatTypeIds[$types[$row]],
                    ]);
                }
            }
        }
    }

    /**
     * @return array<string, string> slug => id
     */
    private function seedGenres(): array
    {
        $rows = [
            ['hanh-dong', 'Hành động'],
            ['hai', 'Hài'],
            ['kinh-di', 'Kinh dị'],
            ['hoat-hinh', 'Hoạt hình'],
            ['tinh-cam', 'Tình cảm'],
            ['khoa-hoc-vien-tuong', 'Khoa học viễn tưởng'],
        ];

        $ids = [];
        foreach ($rows as [$slug, $name]) {
            $ids[$slug] = $this->ensureId(
                'INSERT INTO genres (name, slug) VALUES (:name, :slug)
                 ON CONFLICT (slug) DO NOTHING RETURNING id',
                ['name' => $name, 'slug' => $slug],
                'SELECT id FROM genres WHERE slug = :slug',
                ['slug' => $slug]
            );
        }

        return $ids;
    }

    /**
     * @param array<string, string> $genreIds
     * @return array<string, array{id: string, duration: int, status: string}>
     */
    private function seedMovies(array $genreIds): array
    {
        $today = new DateTimeImmutable('today', new DateTimeZone(self::TIMEZONE));

        $rows = [
            [
                'slug' => 'anh-hung-dem',
                'title' => 'Anh Hùng Đêm',
                'synopsis' => 'Một cựu cảnh sát trở lại thành phố để điều tra chuỗi vụ án bí ẩn. Phim hư cấu dùng cho demo.',
                'duration' => 118,
                'release' => '-18 days',
                'age' => 'T16',
                'format' => '2D',
                'status' => 'NOW_SHOWING',
                'published' => true,
                'genres' => ['hanh-dong'],
                'director' => 'Đạo diễn Demo',
                'cast' => 'Diễn viên Demo A, Diễn viên Demo B',
            ],
            [
                'slug' => 'tieu-lam-ky',
                'title' => 'Tiếu Lâm Ký',
                'synopsis' => 'Nhóm bạn trẻ mở một sân khấu hài nhỏ và gặp vô số tình huống dở khóc dở cười. Phim hư cấu dùng cho demo.',
                'duration' => 102,
                'release' => '-9 days',
                'age' => 'P',
                'format' => '2D',
                'status' => 'NOW_SHOWING',
                'published' => true,
                'genres' => ['hai'],
                'director' => 'Đạo diễn Demo',
                'cast' => 'Diễn viên Demo C, Diễn viên Demo D',
            ],
            [
                'slug' => 'tieng-thi-tham',
                'title' => 'Tiếng Thì Thầm',
                'synopsis' => 'Một gia đình chuyển đến căn nhà cũ và nghe thấy những âm thanh không rõ nguồn gốc. Phim hư cấu dùng cho demo.',
                'duration' => 110,
                'release' => '-3 days',
                'age' => 'T18',
                'format' => '3D',
                'status' => 'NOW_SHOWING',
                'published' => true,
                'genres' => ['kinh-di'],
                'director' => 'Đạo diễn Demo',
                'cast' => 'Diễn viên Demo E, Diễn viên Demo F',
            ],
            [
                'slug' => 'hanh-trinh-sao',
                'title' => 'Hành Trình Sao',
                'synopsis' => 'Chuyến phiêu lưu của một phi hành đoàn nhí giữa các vì sao. Phim hư cấu dùng cho demo.',
                'duration' => 125,
                'release' => '+21 days',
                'age' => 'P',
                'format' => '3D',
                'status' => 'COMING_SOON',
                'published' => true,
                'genres' => ['hoat-hinh', 'khoa-hoc-vien-tuong'],
                'director' => 'Đạo diễn Demo',
                'cast' => 'Lồng tiếng Demo G, Lồng tiếng Demo H',
            ],
            [
                'slug' => 'mua-ha-cuoi',
                'title' => 'Mùa Hạ Cuối',
                'synopsis' => 'Câu chuyện tình cảm của hai người bạn thời đại học trong mùa hè cuối cùng. Phim hư cấu dùng cho demo.',
                'duration' => 95,
                'release' => '+35 days',
                'age' => 'T13',
                'format' => '2D',
                'status' => 'COMING_SOON',
                'published' => true,
                'genres' => ['tinh-cam'],
                'director' => 'Đạo diễn Demo',
                'cast' => 'Diễn viên Demo I, Diễn viên Demo K',
            ],
            [
                'slug' => 'ky-uc-cu',
                'title' => 'Ký Ức Cũ',
                'synopsis' => 'Một người thợ ảnh tìm lại những ký ức đã mất qua các tấm hình cũ. Phim hư cấu dùng cho demo.',
                'duration' => 108,
                'release' => '-90 days',
                'age' => 'T16',
                'format' => '2D',
                'status' => 'ENDED',
                'published' => false,
                'genres' => ['tinh-cam'],
                'director' => 'Đạo diễn Demo',
                'cast' => 'Diễn viên Demo L, Diễn viên Demo M',
            ],
        ];

        $result = [];
        foreach ($rows as $row) {
            $releaseDate = $today->modify($row['release'])->format('Y-m-d');
            $poster = 'https://placehold.co/400x600/1e293b/ffffff?text=' . rawurlencode($row['title']);

            $id = $this->ensureId(
                'INSERT INTO movies
                    (title, slug, synopsis, duration_minutes, release_date, age_rating, language,
                     format, director, cast_list, poster_url, trailer_url, status, is_published)
                 VALUES
                    (:title, :slug, :synopsis, :duration, :release_date, :age_rating, :language,
                     :format, :director, :cast_list, :poster_url, NULL, :status, :is_published)
                 ON CONFLICT (slug) DO NOTHING RETURNING id',
                [
                    'title' => $row['title'],
                    'slug' => $row['slug'],
                    'synopsis' => $row['synopsis'],
                    'duration' => $row['duration'],
                    'release_date' => $releaseDate,
                    'age_rating' => $row['age'],
                    'language' => 'Tiếng Việt',
                    'format' => $row['format'],
                    'director' => $row['director'],
                    'cast_list' => $row['cast'],
                    'poster_url' => $poster,
                    'status' => $row['status'],
                    'is_published' => $row['published'] ? 'true' : 'false',
                ],
                'SELECT id FROM movies WHERE slug = :slug',
                ['slug' => $row['slug']]
            );

            $result[$row['slug']] = [
                'id' => $id,
                'duration' => $row['duration'],
                'status' => $row['status'],
            ];

            $genreStatement = $this->pdo->prepare(
                'INSERT INTO movie_genres (movie_id, genre_id) VALUES (:movie_id, :genre_id)
                 ON CONFLICT (movie_id, genre_id) DO NOTHING'
            );
            foreach ($row['genres'] as $genreSlug) {
                $genreStatement->execute([
                    'movie_id' => $id,
                    'genre_id' => $genreIds[$genreSlug],
                ]);
            }
        }

        return $result;
    }

    /**
     * @param array<string, array{id: string, duration: int, status: string}> $movies
     * @param list<array{id: string, name: string, format: string}> $auditoriums
     */
    private function seedScreenings(array $movies, array $auditoriums): void
    {
        $nowShowing = [];
        foreach ($movies as $movie) {
            if ($movie['status'] === 'NOW_SHOWING') {
                $nowShowing[] = $movie;
            }
        }

        if ($nowShowing === []) {
            return;
        }

        $timezone = new DateTimeZone(self::TIMEZONE);
        $today = new DateTimeImmutable('today', $timezone);
        $slots = [10, 15, 19];
        $slotMinutes = [0, 0, 30];

        $screeningStatement = $this->pdo->prepare(
            'INSERT INTO screenings
                (movie_id, auditorium_id, starts_at, ends_at, blocked_until,
                 cleaning_minutes, base_price, format, status)
             VALUES
                (:movie_id, :auditorium_id, :starts_at, :ends_at, :blocked_until,
                 15, :base_price, :format, :status)
             RETURNING id'
        );

        $seatsStatement = $this->pdo->prepare(
            "INSERT INTO screening_seats (screening_id, seat_id, price, status)
             SELECT :screening_id, s.id,
                    (round((:base_price)::numeric * st.price_multiplier / 1000.0) * 1000)::int,
                    'AVAILABLE'
             FROM seats s
             JOIN seat_types st ON st.id = s.seat_type_id
             WHERE s.auditorium_id = :auditorium_id AND s.is_active = true
             ON CONFLICT (screening_id, seat_id) DO NOTHING"
        );

        foreach ($auditoriums as $auditoriumIndex => $auditorium) {
            $basePrice = $auditorium['format'] === '3D' ? 95000 : 75000;

            for ($day = 0; $day < 7; $day++) {
                foreach ($slots as $slotIndex => $hour) {
                    $startsAt = $today
                        ->modify('+' . $day . ' days')
                        ->setTime($hour, $slotMinutes[$slotIndex], 0);
                    $endsAt = $startsAt->modify('+' . $nowShowing[($auditoriumIndex + $slotIndex + $day) % count($nowShowing)]['duration'] . ' minutes');
                    $blockedUntil = $endsAt->modify('+15 minutes');
                    $movie = $nowShowing[($auditoriumIndex + $slotIndex + $day) % count($nowShowing)];

                    $existing = $this->pdo->prepare(
                        'SELECT id FROM screenings WHERE auditorium_id = :auditorium_id AND starts_at = :starts_at'
                    );
                    $existing->execute([
                        'auditorium_id' => $auditorium['id'],
                        'starts_at' => $startsAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:sP'),
                    ]);
                    $screeningId = $existing->fetchColumn();
                    $existing->closeCursor();

                    if ($screeningId === false) {
                        $screeningStatement->execute([
                            'movie_id' => $movie['id'],
                            'auditorium_id' => $auditorium['id'],
                            'starts_at' => $startsAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:sP'),
                            'ends_at' => $endsAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:sP'),
                            'blocked_until' => $blockedUntil->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:sP'),
                            'base_price' => $basePrice,
                            'format' => $auditorium['format'],
                            'status' => 'OPEN',
                        ]);
                        $screeningId = $screeningStatement->fetchColumn();
                        $screeningStatement->closeCursor();
                    }

                    if ($screeningId === false || $screeningId === null) {
                        continue;
                    }

                    $seatsStatement->execute([
                        'screening_id' => $screeningId,
                        'base_price' => $basePrice,
                        'auditorium_id' => $auditorium['id'],
                    ]);
                }
            }
        }
    }

    private function seedUsers(): void
    {
        $rows = [
            ['admin1@example.com', 'Quản trị Demo', 'ADMIN', '0900000001'],
            ['staff1@example.com', 'Nhân viên Demo', 'STAFF', '0900000002'],
            ['customer1@example.com', 'Khách Hàng Một', 'CUSTOMER', '0900000003'],
            ['customer2@example.com', 'Khách Hàng Hai', 'CUSTOMER', '0900000004'],
        ];

        $exists = $this->pdo->prepare('SELECT 1 FROM users WHERE lower(email) = lower(:email)');
        $insert = $this->pdo->prepare(
            'INSERT INTO users (email, password_hash, full_name, phone, role, status, email_verified_at)
             VALUES (:email, :password_hash, :full_name, :phone, :role, :status, now())'
        );

        foreach ($rows as [$email, $fullName, $role, $phone]) {
            $exists->execute(['email' => $email]);
            if ($exists->fetchColumn() !== false) {
                $exists->closeCursor();
                continue;
            }
            $exists->closeCursor();

            $insert->execute([
                'email' => $email,
                'password_hash' => password_hash($this->demoPassword, PASSWORD_DEFAULT),
                'full_name' => $fullName,
                'phone' => $phone,
                'role' => $role,
                'status' => 'ACTIVE',
            ]);
        }
    }

    private function seedPolicies(): void
    {
        $rows = [
            [
                'quy-dinh-chung',
                'Quy định chung',
                'GENERAL',
                'Vui lòng có mặt tại rạp trước giờ chiếu 15 phút. Xuất trình mã vé khi được yêu cầu. Không mang đồ ăn, thức uống từ bên ngoài vào phòng chiếu.',
            ],
            [
                'phan-loai-tuoi',
                'Quy định phân loại độ tuổi',
                'AGE_RATING',
                'Khán giả cần mang giấy tờ tùy thân để kiểm tra độ tuổi khi xem phim có nhãn T13, T16 hoặc T18. Trẻ em dưới 13 tuổi chỉ được vào phim nhãn P hoặc K khi có người lớn đi kèm.',
            ],
            [
                'doi-huy-ve',
                'Quy định đổi và hủy vé',
                'TICKET_CHANGE',
                'Vé đã thanh toán không được hủy tự động trong phiên bản demo. Yêu cầu đổi/hủy cần liên hệ quầy vé và chỉ được xử lý khi còn hạn theo chính sách của rạp.',
            ],
            [
                'noi-quy-phong',
                'Nội quy phòng chiếu',
                'ROOM_RULES',
                'Giữ trật tự, không sử dụng điện thoại trong suốt thời gian chiếu. Không quay phim, chụp ảnh màn hình. Vui lòng giữ gìn tài sản chung của rạp.',
            ],
        ];

        $statement = $this->pdo->prepare(
            'INSERT INTO cinema_policies
                (cinema_id, slug, title, category, content, is_published, published_at)
             VALUES
                (NULL, :slug, :title, :category, :content, true, now())
             ON CONFLICT (slug) DO NOTHING'
        );

        foreach ($rows as [$slug, $title, $category, $content]) {
            $statement->execute([
                'slug' => $slug,
                'title' => $title,
                'category' => $category,
                'content' => $content,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $insertParams
     * @param array<string, mixed> $selectParams
     */
    private function ensureId(string $insertSql, array $insertParams, string $selectSql, array $selectParams): string
    {
        $insert = $this->pdo->prepare($insertSql);
        $insert->execute($insertParams);
        $id = $insert->fetchColumn();
        $insert->closeCursor();

        if (is_string($id) && $id !== '') {
            return $id;
        }

        $select = $this->pdo->prepare($selectSql);
        $select->execute($selectParams);
        $existing = $select->fetchColumn();
        $select->closeCursor();

        if (!is_string($existing) || $existing === '') {
            throw new \RuntimeException('Không thể đảm bảo bản ghi seed tồn tại.');
        }

        return $existing;
    }
}
