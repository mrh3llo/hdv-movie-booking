<?php

declare(strict_types=1);

use App\Support\Cli;
use App\Support\Database;
use App\Support\SchemaState;

$config = require __DIR__ . '/bootstrap.php';
$options = Cli::options($argv);
$directory = $config['paths']['src'] . '/database';
try {
    $database = new Database($config['db'], $config['app']['env']);
    $pdo = $database->pdo();
    $pdo->exec('BEGIN TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
    $pdo->exec("SET LOCAL statement_timeout='15s'");
    $state = SchemaState::inspect($pdo, $directory);
    $identity = $database->identityFingerprint();
    $tables = array_column($state['tables'], 'tablename');
    if (!in_array('users', $tables, true) || !in_array('screenings', $tables, true)) {
        throw new RuntimeException('Main không có nền tảng 001 đã biết; dừng, không cài schema tổng hợp.');
    }
    $history = in_array('schema_migrations', $tables, true)
        ? $pdo->query('SELECT version,applied_at FROM public.schema_migrations ORDER BY version')->fetchAll() : [];
    $state['migrationHistory'] = $history;
    $state['identitySha256'] = $identity;
    if (file_put_contents($config['logging']['dir'] . '/main-schema-inspection.json', json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX) === false) {
        throw new RuntimeException('Không ghi được bằng chứng preflight cục bộ; dừng.');
    }

    if (isset($options['verify-and-freeze'])) {
        $approvedHash = $options['approved-review-sha256'] ?? '';
        $reviewPath = $directory . '/review/UPDATE-MAIN.sql';
        if (!is_string($approvedHash) || !preg_match('/^[a-f0-9]{64}$/', $approvedHash)
            || !is_file($reviewPath) || !hash_equals(hash_file('sha256', $reviewPath), $approvedHash)) {
            throw new RuntimeException('Freeze cần SHA-256 chính xác của gói review đã được người dùng duyệt; không tự duyệt.');
        }
        if (!str_contains((string) file_get_contents($reviewPath), '-- SOURCE-SHA256: ' . hash_file('sha256', $directory . '/schema.sql'))) {
            throw new RuntimeException('Source schema đã thay đổi sau khi tạo gói duyệt; không freeze với source khác.');
        }
        $checks = $pdo->query(file_get_contents($directory . '/verification/post-migration.sql'))->fetchAll();
        foreach ($checks as $check) {
            if (!filter_var($check['pass'], FILTER_VALIDATE_BOOL)) {
                throw new RuntimeException('Chưa đạt postflight: ' . $check['check_name']);
            }
        }
        $source = (string) file_get_contents($directory . '/schema.sql');
        preg_match_all('/^CREATE (?:UNIQUE )?INDEX (?:IF NOT EXISTS )?([a-z_]+)/m', $source, $indexes);
        if (array_diff($indexes[1], array_column($state['indexes'], 'indexname')) !== []) {
            throw new RuntimeException('Thiếu index đã đặc tả; không freeze.');
        }
        if (array_diff(SchemaState::requiredConstraintNames($directory), array_column($state['constraints'], 'conname')) !== []) {
            throw new RuntimeException('Thiếu constraint có tên đã đặc tả; không freeze.');
        }
        if (!in_array(SchemaState::VERSION, array_column($history, 'version'), true)) {
            throw new RuntimeException('Chưa có bằng chứng áp dụng version cuối; không tự thêm history.');
        }
        $pdo->rollBack();
        $freeze = ['status' => 'FROZEN', 'version' => SchemaState::VERSION,
            'sourceSha256' => hash_file('sha256', $directory . '/schema.sql'),
            'identitySha256' => $identity, 'deployedSha256' => $state['fingerprint'],
            'approvedReviewSha256' => $approvedHash, 'verifiedAt' => gmdate(DATE_ATOM)];
        if (file_put_contents($directory . '/freeze.json', json_encode($freeze, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX) === false) {
            throw new RuntimeException('Main chỉ mới được đọc/xác minh, chưa ghi được freeze artifact; không báo freeze thành công.');
        }
        Cli::line('Đã xác minh/freeze schema bằng truy vấn chỉ đọc; không thay đổi cấu trúc Main.');
        exit(0);
    }

    $pending = [];
    $columns = array_map(static fn ($row): string => $row['table_name'] . '.' . $row['column_name'], $state['columns']);
    $catalogFields = ['provinces.external_code','provinces.division_type','provinces.codename','provinces.phone_code','provinces.source','provinces.synced_at'];
    $catalogMatches = count(array_intersect($catalogFields, $columns)) + (in_array('rate_limits', $tables, true) ? 1 : 0);
    if ($catalogMatches === 0) {
        $pending[] = '002_province_catalog_v2';
    } elseif ($catalogMatches !== 7) {
        throw new RuntimeException('002 có trạng thái áp dụng một phần; cần đối chiếu trước khi tạo gói.');
    }
    if (!in_array('users.cinema_id', $columns, true)) {
        $pending[] = '003_staff_cinema_scope';
    } elseif (!in_array('users_staff_cinema_check',array_column($state['constraints'],'conname'),true)
        || !in_array('users_cinema_idx',array_column($state['indexes'],'indexname'),true)) {
        throw new RuntimeException('003 có cột nhưng thiếu constraint/index; dừng để review schema thực tế.');
    }
    $deferredTables = ['cinema_technologies','cinema_technology_links','membership_plans','subscriptions','subscription_payments',
        'promotions','promotion_scopes','promotion_redemptions','news','rental_requests','auditorium_reservations',
        'ticket_redemptions','phone_challenges','payment_events','booking_cancellation_requests','refunds'];
    $presentDeferred = array_intersect($deferredTables, $tables);
    if ($presentDeferred !== []) {
        Cli::line('Ghi nhận bảng P2/P3 hiện hữu nhưng không tham gia MVP: ' . implode(', ', $presentDeferred));
    }
    // Chỉ ghi history của SQL thực sự sẽ chạy; không baseline 001 thủ công.
    $appliedVersions = array_column($history,'version');
    foreach ($pending as $version) {
        if (in_array($version,$appliedVersions,true)) {
            throw new RuntimeException('History và cấu trúc mâu thuẫn ở ' . $version . '; không tự chạy lại để sửa.');
        }
    }
    if (in_array(SchemaState::VERSION,$appliedVersions,true)) {
        if ($pending !== []) {
            throw new RuntimeException('History ghi version cuối nhưng còn thiếu cấu trúc; cần review drift.');
        }
        foreach ($pdo->query(file_get_contents($directory . '/verification/post-migration.sql'))->fetchAll() as $check) {
            if (!filter_var($check['pass'],FILTER_VALIDATE_BOOL)) {
                throw new RuntimeException('Schema/version hiện hữu lệch postflight; không tự ghi đè history hoặc sửa quyền.');
            }
        }
    } elseif (!in_array(SchemaState::VERSION,$appliedVersions,true)) {
        $pending[] = '006_mvp_simplified';
    }
    $pdo->rollBack();

    $sql = "-- GÓI REVIEW, CHỈ CHẠY SAU PHÊ DUYỆT. Không chạy schema.sql hoặc 001.\n-- SOURCE-SHA256: "
        . hash_file('sha256', $directory . '/schema.sql') . "\nBEGIN;\nSET LOCAL search_path=public,pg_catalog;\nSET LOCAL lock_timeout='5s';\nSET LOCAL statement_timeout='120s';\n";
    $sql .= "DO \$guard\$\n";
    $sql .= "BEGIN\n";
    $sql .= "  IF (SELECT count(*) FROM pg_tables WHERE schemaname='public' AND tablename IN (\n";
    $sql .= "    'users','auth_tokens','email_verification_tokens','password_reset_tokens','provinces','cinemas',\n";
    $sql .= "    'seat_types','auditoriums','seats','movies','genres','movie_genres','screenings','seat_holds',\n";
    $sql .= "    'screening_seats','seat_hold_items','bookings','booking_items','payments','tickets','email_deliveries',\n";
    $sql .= "    'cinema_policies','audit_logs','schema_migrations','rate_limits')) <> 25 THEN\n";
    $sql .= "    RAISE EXCEPTION 'MVP schema mismatch';\n";
    $sql .= "  END IF;\n";
    $sql .= "END\n";
    $sql .= "\$guard\$;\n";
    $sql .= "CREATE TABLE IF NOT EXISTS public.schema_migrations(version text PRIMARY KEY,applied_at timestamptz NOT NULL DEFAULT now());\n";
    if ($history === []) {
        $sql .= "\n-- Reconciling verified existing structure: no CREATE/ALTER/DROP statements.\n";
        foreach (['001_initial_schema','002_province_catalog_v2','003_staff_cinema_scope','006_mvp_simplified'] as $version) {
            $sql .= "INSERT INTO public.schema_migrations(version) VALUES ('" . $version . "') ON CONFLICT(version) DO NOTHING;\n";
        }
    }
    foreach ($pending as $version) {
        $sql .= "\n-- " . $version . "\n" . file_get_contents($directory . '/migrations/' . $version . '.sql') . "\n";
        $sql .= "INSERT INTO public.schema_migrations(version) VALUES ('" . $version . "') ON CONFLICT(version) DO NOTHING;\n";
    }
    $sql .= "COMMIT;\n";
    $reviewDirectory = $directory . '/review';
    if (!is_dir($reviewDirectory)) {
        if (!mkdir($reviewDirectory, 0700, true)) {
            throw new RuntimeException('Không tạo được thư mục review cục bộ.');
        }
    }
    if (file_put_contents($reviewDirectory . '/UPDATE-MAIN.sql', $sql, LOCK_EX) === false) {
        throw new RuntimeException('Không ghi được gói SQL review; chưa có gói để duyệt.');
    }
    Cli::line('Chỉ đọc Main, đã tạo review/UPDATE-MAIN.sql; CHƯA thi hành SQL.');
    Cli::line($pending === [] ? 'Không cần thêm thay đổi cấu trúc; vẫn cần review trạng thái Main trước freeze.' : 'Thứ tự đề nghị: ' . implode(' -> ', $pending));
    Cli::line('Fingerprint hiện tại: ' . $state['fingerprint']);
    Cli::line('SHA-256 gói review: ' . hash('sha256', $sql));
    Cli::line('Cần review metadata đầy đủ, mapping/records và backup trước khi xin duyệt.');
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    Cli::error('Finalization dừng: ' . ($exception instanceof PDOException ? 'Lỗi PostgreSQL; không in SQL/credential.' : $exception->getMessage()));
    exit(1);
}
