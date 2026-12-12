<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Support\Database;
use App\Support\DatabaseException;
use PHPUnit\Framework\TestCase;

final class ProductionConfigTest extends TestCase
{
    public function testBackendBootstrapsFromRenderEnvironmentWithoutDotEnvFile(): void
    {
        $backendPath = dirname(__DIR__, 2);
        $sandbox = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cinema-production-config-' . bin2hex(random_bytes(8));
        $sandboxConfig = $sandbox . DIRECTORY_SEPARATOR . 'config';
        self::assertTrue(mkdir($sandboxConfig, 0700, true));

        foreach (['bootstrap.php', 'config.php', 'Env.php'] as $file) {
            self::assertTrue(copy(
                $backendPath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . $file,
                $sandboxConfig . DIRECTORY_SEPARATOR . $file
            ));
        }

        $databaseFile = $backendPath . DIRECTORY_SEPARATOR . 'support' . DIRECTORY_SEPARATOR . 'Database.php';
        $databaseExceptionFile = $backendPath . DIRECTORY_SEPARATOR . 'support' . DIRECTORY_SEPARATOR . 'DatabaseException.php';
        $bootstrapFile = $sandboxConfig . DIRECTORY_SEPARATOR . 'bootstrap.php';
        $code = 'require ' . var_export($databaseFile, true) . ';'
            . 'require ' . var_export($databaseExceptionFile, true) . ';'
            . '$target = ['
            . '"host" => "aws-0-ap-southeast-1.pooler.supabase.com",'
            . '"port" => 5432, "database" => "postgres", "username" => "postgres.test-project"'
            . '];'
            . 'putenv("APP_ENV=production");'
            . 'putenv("APP_DEBUG=false");'
            . 'putenv("DB_HOST=" . $target["host"]);'
            . 'putenv("DB_PORT=" . $target["port"]);'
            . 'putenv("DB_DATABASE=" . $target["database"]);'
            . 'putenv("DB_USERNAME=" . $target["username"]);'
            . 'putenv("DB_PASSWORD=not-a-real-password");'
            . 'putenv("DB_SSLMODE=require");'
            . 'putenv("MAIN_TARGET_FINGERPRINT=" . \App\Support\Database::targetFingerprint($target));'
            . '$config = require ' . var_export($bootstrapFile, true) . ';'
            . 'new \App\Support\Database($config["db"], "production");'
            . 'echo json_encode(['
            . '"envFileAbsent" => !is_file(dirname(dirname(' . var_export($bootstrapFile, true) . ')) . DIRECTORY_SEPARATOR . ".env"),'
            . '"environment" => $config["app"]["env"],'
            . '"debug" => $config["app"]["debug"],'
            . '"sslmode" => $config["db"]["sslmode"]'
            . ']);';

        try {
            $process = proc_open(
                [PHP_BINARY, '-r', $code],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes
            );
            self::assertIsResource($process);
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);

            self::assertSame(0, $exitCode, (string) $stderr);
            $result = json_decode((string) $stdout, true, 512, JSON_THROW_ON_ERROR);
            self::assertTrue($result['envFileAbsent']);
            self::assertSame('production', $result['environment']);
            self::assertFalse($result['debug']);
            self::assertSame('require', $result['sslmode']);
        } finally {
            foreach (glob($sandboxConfig . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($sandboxConfig);
            rmdir($sandbox);
        }
    }

    public function testMissingProductionFingerprintNamesOnlyTheMissingVariable(): void
    {
        $backendPath = dirname(__DIR__, 2);
        $sandbox = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cinema-production-missing-' . bin2hex(random_bytes(8));
        $sandboxConfig = $sandbox . DIRECTORY_SEPARATOR . 'config';
        self::assertTrue(mkdir($sandboxConfig, 0700, true));

        foreach (['bootstrap.php', 'config.php', 'Env.php'] as $file) {
            self::assertTrue(copy(
                $backendPath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . $file,
                $sandboxConfig . DIRECTORY_SEPARATOR . $file
            ));
        }

        $databaseFile = $backendPath . DIRECTORY_SEPARATOR . 'support' . DIRECTORY_SEPARATOR . 'Database.php';
        $databaseExceptionFile = $backendPath . DIRECTORY_SEPARATOR . 'support' . DIRECTORY_SEPARATOR . 'DatabaseException.php';
        $bootstrapFile = $sandboxConfig . DIRECTORY_SEPARATOR . 'bootstrap.php';
        $code = 'require ' . var_export($databaseFile, true) . ';'
            . 'require ' . var_export($databaseExceptionFile, true) . ';'
            . 'putenv("APP_ENV=production");'
            . 'putenv("DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com");'
            . 'putenv("DB_PORT=5432");'
            . 'putenv("DB_DATABASE=postgres");'
            . 'putenv("DB_USERNAME=postgres.test-project");'
            . 'putenv("DB_PASSWORD=not-a-real-password");'
            . 'putenv("DB_SSLMODE=require");'
            . 'putenv("MAIN_TARGET_FINGERPRINT");'
            . 'try { $config = require ' . var_export($bootstrapFile, true) . ';'
            . 'new \App\Support\Database($config["db"], "production");'
            . 'echo json_encode(["unexpected" => "accepted"]);'
            . '} catch (\App\Support\DatabaseException $exception) {'
            . 'echo json_encode($exception->diagnosticContext());'
            . '}';

        try {
            $process = proc_open(
                [PHP_BINARY, '-r', $code],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes
            );
            self::assertIsResource($process);
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);

            self::assertSame(0, $exitCode, (string) $stderr);
            $diagnostic = json_decode((string) $stdout, true, 512, JSON_THROW_ON_ERROR);
            self::assertSame(DatabaseException::CONFIG_MISSING, $diagnostic['category']);
            self::assertSame(['MAIN_TARGET_FINGERPRINT'], $diagnostic['missingVariables']);
            self::assertStringNotContainsString('not-a-real-password', (string) $stdout);
        } finally {
            foreach (glob($sandboxConfig . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($sandboxConfig);
            rmdir($sandbox);
        }
    }
}
