<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use RuntimeException;

final class SchemaState
{
    public const VERSION = '006_mvp_simplified';

    public static function tables(string $directory): array
    {
        preg_match_all('/^CREATE TABLE (?:IF NOT EXISTS )?([a-z_]+)/m', (string) file_get_contents($directory . '/schema.sql'), $matches);
        $tables = array_values(array_unique($matches[1]));
        sort($tables);
        return $tables;
    }

    public static function fingerprintSql(string $directory): string
    {
        return rtrim(trim((string) file_get_contents($directory . '/verification/schema-fingerprint.sql')), ';');
    }

    public static function requiredConstraintNames(string $directory): array
    {
        preg_match_all('/(?<!DROP )\bCONSTRAINT ([a-z_]+)/', (string) file_get_contents($directory . '/schema.sql'), $matches);
        return array_values(array_unique($matches[1]));
    }

    public static function fingerprint(PDO $pdo, string $directory): string
    {
        $value = $pdo->query(self::fingerprintSql($directory))->fetchColumn();
        if (!is_string($value) || preg_match('/^[a-f0-9]{64}$/', $value) !== 1) {
            throw new RuntimeException('Không đọc được fingerprint schema Main.');
        }
        return $value;
    }

    public static function assertFrozen(Database $database, string $directory): void
    {
        $path = $directory . '/freeze.json';
        $freeze = is_file($path) ? json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : [];
        if (($freeze['status'] ?? null) !== 'FROZEN' || ($freeze['version'] ?? null) !== self::VERSION
            || ($freeze['sourceSha256'] ?? null) !== hash_file('sha256', $directory . '/schema.sql')) {
            throw new RuntimeException('Schema Main chưa được duyệt/áp dụng/xác minh và freeze; chưa được chạy test ghi hoặc tiếp Phase 03.');
        }
        if (!hash_equals((string) ($freeze['identitySha256'] ?? ''), $database->identityFingerprint())
            || !hash_equals((string) ($freeze['deployedSha256'] ?? ''), self::fingerprint($database->pdo(), $directory))) {
            throw new RuntimeException('Danh tính hoặc schema Main lệch bản freeze; dừng test, không tự sửa cấu trúc.');
        }
    }

    public static function inspect(PDO $pdo, string $directory): array
    {
        return [
            'fingerprint' => self::fingerprint($pdo, $directory),
            'tables' => $pdo->query("SELECT tablename,rowsecurity FROM pg_tables WHERE schemaname='public' ORDER BY tablename")->fetchAll(),
            'columns' => $pdo->query("SELECT table_name,column_name,data_type,is_nullable,column_default
                FROM information_schema.columns WHERE table_schema='public' ORDER BY table_name,ordinal_position")->fetchAll(),
            'constraints' => $pdo->query("SELECT c.relname AS table_name,k.conname,k.contype,k.convalidated,
                pg_get_constraintdef(k.oid) AS definition FROM pg_constraint k JOIN pg_class c ON c.oid=k.conrelid
                JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' ORDER BY c.relname,k.conname")->fetchAll(),
            'indexes' => $pdo->query("SELECT tablename,indexname,indexdef FROM pg_indexes WHERE schemaname='public' ORDER BY tablename,indexname")->fetchAll(),
            'policies' => $pdo->query("SELECT schemaname,tablename,policyname,permissive,roles,cmd FROM pg_policies WHERE schemaname='public' ORDER BY tablename,policyname")->fetchAll(),
            'views' => $pdo->query("SELECT c.relname,pg_get_userbyid(c.relowner) AS owner,c.reloptions,c.relacl::text AS privileges
                FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
                WHERE n.nspname='public' AND c.relkind IN ('v','m') ORDER BY c.relname")->fetchAll(),
            'functions' => $pdo->query("SELECT p.proname,pg_get_function_identity_arguments(p.oid) AS arguments,
                p.prosecdef AS security_definer,p.proacl::text AS privileges
                FROM pg_proc p JOIN pg_namespace n ON n.oid=p.pronamespace
                WHERE n.nspname='public' AND (p.prosecdef OR p.proname LIKE 'cinema_%') ORDER BY p.proname,arguments")->fetchAll(),
        ];
    }
}
