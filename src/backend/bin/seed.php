<?php

declare(strict_types=1);

use App\Services\ProvinceSyncService;
use App\Services\ReferenceSeeder;
use App\Support\Cli;
use App\Support\Database;
use App\Support\SchemaState;

$config = require __DIR__ . '/bootstrap.php';
$options = Cli::options($argv);
if (!isset($options['apply'])) {
    Cli::line('Preview: chỉ đồng bộ 34 tỉnh v2 và bổ sung 4 mã công nghệ nếu thiếu. Không tạo user/mật khẩu demo, phim/rạp hoặc ghi đè dữ liệu đang có.');
    Cli::line('Sau khi schema đã freeze: php bin/seed.php --env=base --apply.');
    exit(0);
}
try {
    $database = new Database($config['db'], $config['app']['env']);
    SchemaState::assertFrozen($database, $config['paths']['src'] . '/database');
    $catalog = ProvinceSyncService::fetchFromApi();
    $result = (new ReferenceSeeder($database->pdo()))->run($catalog['data'],$catalog['source']);
    Cli::line('Đã seed danh mục tham chiếu trên Main; giữ UUID/quan hệ và tài khoản hiện hữu.');
    Cli::line('Tỉnh/thành hợp lệ: ' . $result['total']);
} catch (Throwable $error) {
    Cli::error('Seed dừng: ' . ($error instanceof PDOException ? 'Lỗi PostgreSQL, không in SQL/dữ liệu.' : $error->getMessage()));
    exit(1);
}
