<?php

declare(strict_types=1);

use App\Services\ProvinceSyncService;
use App\Support\Cli;
use App\Support\Database;
use App\Support\SchemaState;

$config = require __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';
$options = Cli::options($argv);

$source = isset($options['source']) && is_string($options['source']) ? $options['source'] : 'api';
$fixture = isset($options['fixture']) && is_string($options['fixture'])
    ? $options['fixture']
    : $config['paths']['province_fixture'];

if (!in_array($source, ['api', 'fixture'], true)) {
    Cli::error('Nguồn không hợp lệ. Dùng --source=api hoặc --source=fixture.');
    exit(2);
}

try {
    if (isset($options['dry-run'])) {
        $payload = $source === 'fixture'
            ? ProvinceSyncService::loadFixture($fixture)
            : ProvinceSyncService::fetchFromApi();
        $validated = ProvinceSyncService::validate($payload['data']);
        Cli::line('Dry-run: dữ liệu hợp lệ, ' . count($validated) . ' tỉnh/thành. Không ghi database.');
        exit(0);
    }

    if ($source === 'fixture') {
        throw new RuntimeException('Snapshot chưa xác minh chỉ dùng dry-run/unit. Ghi Main cần catalog lấy trực tiếp từ nguồn v2.');
    }
    $database = new Database($config['db'], $config['app']['env']);
    SchemaState::assertFrozen($database, $config['paths']['src'] . '/database');
    $service = new ProvinceSyncService($database->pdo());

    $result = $source === 'fixture'
        ? $service->syncFromFixture($fixture)
        : $service->syncFromApi();

    Cli::line('Đồng bộ tỉnh/thành hoàn tất trên database: ' . $config['db']['database']);
    Cli::line('  Nguồn:        ' . $source);
    Cli::line('  Tổng:         ' . $result['total']);
    Cli::line('  Thêm mới:     ' . $result['inserted']);
    Cli::line('  Cập nhật:     ' . $result['updated']);
    Cli::line('  Ngừng hoạt động: ' . $result['deactivated']);
    exit(0);
} catch (Throwable $exception) {
    Cli::error('Đồng bộ thất bại: ' . $exception->getMessage());
    Cli::error('Danh mục cũ được giữ nguyên.');
    exit(1);
}
