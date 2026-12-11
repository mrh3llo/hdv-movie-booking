<?php

declare(strict_types=1);

use App\Support\Database;
use App\Support\Cli;
use App\Support\SchemaState;

$config = require __DIR__ . '/bootstrap.php';
try {
    $database = new Database($config['db'], $config['app']['env']);
    $pdo = $database->pdo();
    $pdo->exec('BEGIN TRANSACTION READ ONLY');
    $pdo->exec("SET LOCAL statement_timeout='15s'");
    $info = $database->check();
    if ($config['app']['env'] === 'base' && !$info['ssl']) {
        throw new RuntimeException('Kết nối remote chưa bật TLS.');
    }
    $report = ['connection' => $info, 'targetSha256' => $config['db']['approved_target_hash'],
        'identitySha256' => $database->identityFingerprint()];
    $report['role'] = $pdo->query("SELECT current_user AS role, rolsuper, rolcreaterole, rolcreatedb,
        has_schema_privilege(current_user, 'public', 'USAGE') AS schema_usage,
        has_schema_privilege(current_user, 'public', 'CREATE') AS schema_create
        FROM pg_roles WHERE rolname = current_user")->fetch();
    $report = array_merge($report, SchemaState::inspect($pdo, $config['paths']['src'] . '/database'));
    $tables = $pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public'")->fetchAll(PDO::FETCH_COLUMN);
    $report['counts'] = [];
    foreach (SchemaState::tables($config['paths']['src'] . '/database') as $table) {
        if (in_array($table, $tables, true)) {
            $report['counts'][$table] = (int) $pdo->query('SELECT count(*) FROM ' . $table)->fetchColumn();
        }
    }
    $report['migrations'] = in_array('schema_migrations', $tables, true)
        ? $pdo->query('SELECT version, applied_at FROM schema_migrations ORDER BY version')->fetchAll() : null;
    if (in_array('provinces', $tables, true) && in_array('cinemas', $tables, true)) {
        $report['legacy_mapping'] = $pdo->query("SELECT p.id, p.code, p.name,
            count(c.id) AS cinemas FROM provinces p LEFT JOIN cinemas c ON c.province_id = p.id
            GROUP BY p.id, p.code, p.name ORDER BY p.code")->fetchAll();
    }
    if (in_array('users', $tables, true)) {
        $report['users_summary'] = $pdo->query('SELECT role, status, email_verified_at IS NOT NULL AS verified,
            count(*) FROM users GROUP BY role, status, verified ORDER BY role, status, verified')->fetchAll();
        $report['demo_accounts'] = (int) $pdo->query("SELECT count(*) FROM users WHERE lower(email) IN
            ('admin1@example.com','staff1@example.com','customer1@example.com','customer2@example.com')")->fetchColumn();
    }
    $report['privileges'] = $pdo->query("SELECT grantee,table_name,privilege_type FROM information_schema.table_privileges
        WHERE table_schema='public' ORDER BY table_name,grantee,privilege_type")->fetchAll();
    $pdo->rollBack();
    Cli::line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    Cli::error('Kiểm tra chỉ đọc thất bại: ' . $exception::class . '. Kiểm tra kết nối/TLS và quyền đọc.');
    exit(1);
}
