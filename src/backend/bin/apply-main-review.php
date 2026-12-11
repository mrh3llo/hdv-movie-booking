<?php

declare(strict_types=1);

use App\Support\Cli;
use App\Support\Database;

$config = require __DIR__ . '/bootstrap.php';
$options = App\Support\Cli::options($argv);
$review = $config['paths']['src'] . '/database/review/UPDATE-MAIN.sql';
$approvedHash = (string) ($options['approved-review-sha256'] ?? '');

if (!preg_match('/^[a-f0-9]{64}$/', $approvedHash)
    || !is_file($review)
    || !hash_equals(hash_file('sha256', $review), $approvedHash)) {
    Cli::error('Hash gói không khớp; không thực thi SQL Main.');
    exit(1);
}

try {
    $database = new Database($config['db'], $config['app']['env']);
    $pdo = $database->pdo();
    $sql = (string) file_get_contents($review);
    $sql = preg_replace('/^--.*$/m', '', $sql) ?? $sql;
    $statements = [];
    $current = '';
    $dollarTag = null;
    $length = strlen($sql);
    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        if ($char === '$') {
            if (preg_match('/\A(\$[A-Za-z_][A-Za-z0-9]*\$|\$\$)/', substr($sql, $i), $tagMatch) === 1) {
                $tag = $tagMatch[1];
                if ($dollarTag === null) {
                    $dollarTag = $tag;
                } elseif ($dollarTag === $tag) {
                    $dollarTag = null;
                }
                $current .= $tag;
                $i += strlen($tag) - 1;
                continue;
            }
        }
        if ($char === ';' && $dollarTag === null) {
            $statement = trim($current);
            if ($statement !== '' && !preg_match('/^(?:BEGIN|COMMIT)$/i', $statement)) {
                $statements[] = $statement;
            }
            $current = '';
            continue;
        }
        $current .= $char;
    }
    $pdo->beginTransaction();
    foreach ($statements as $index => $statement) {
        try {
            $pdo->exec($statement);
        } catch (PDOException $exception) {
            $prefix = strtoupper(substr(ltrim($statement), 0, 12));
            throw new RuntimeException('Statement ' . ($index + 1) . ' prefix ' . $prefix . ' thất bại [' . $exception->getCode() . ']');
        }
    }
    $pdo->commit();
    Cli::line('Đã thực thi gói review đã duyệt và Main hiện đã reconcile migration history.');
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $code = method_exists($exception, 'getCode') ? (string) $exception->getCode() : '';
    $detail = $exception instanceof RuntimeException ? $exception->getMessage() : '';
    Cli::error('Thực thi gói dừng [' . $code . '] ' . $detail . '. Package guard hoặc PostgreSQL đã rollback.');
    exit(1);
}
