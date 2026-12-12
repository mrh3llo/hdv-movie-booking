<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Config\Env;
use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    public function testProcessEnvironmentWorksWithoutTemplateKey(): void
    {
        putenv('CINEMA_PROCESS_ONLY_TEST=available');
        try {
            self::assertSame('available', \App\Config\Env::get('CINEMA_PROCESS_ONLY_TEST'));
            self::assertSame('available', \App\Config\Env::raw('CINEMA_PROCESS_ONLY_TEST'));
        } finally {
            putenv('CINEMA_PROCESS_ONLY_TEST');
        }
    }

    public function testProductionProcessVariablesLoadWithoutPhysicalEnvFile(): void
    {
        $envFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'Env.php';
        $missingDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cinema-no-env-' . bin2hex(random_bytes(8));
        $code = 'require ' . var_export($envFile, true) . ';'
            . 'putenv("APP_ENV=production");'
            . 'putenv("APP_DEBUG=false");'
            . 'putenv("DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com");'
            . 'putenv("DB_PORT=5432");'
            . '\App\Config\Env::load(' . var_export($missingDirectory, true) . ');'
            . 'echo json_encode(['
            . '"environment" => \App\Config\Env::get("APP_ENV"),'
            . '"debug" => \App\Config\Env::bool("APP_DEBUG", true),'
            . '"host" => \App\Config\Env::get("DB_HOST"),'
            . '"port" => \App\Config\Env::int("DB_PORT")'
            . ']);';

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
        $config = json_decode((string) $stdout, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('production', $config['environment']);
        self::assertFalse($config['debug']);
        self::assertSame('aws-0-ap-southeast-1.pooler.supabase.com', $config['host']);
        self::assertSame(5432, $config['port']);
    }

    public function testProcessEnvironmentOverridesDotEnvValues(): void
    {
        $envFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'Env.php';
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cinema-env-precedence-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory, 0700, true));
        file_put_contents($directory . DIRECTORY_SEPARATOR . '.env', "APP_ENV=base\nDB_HOST=dotenv.invalid\n");

        $code = 'require ' . var_export($envFile, true) . ';'
            . 'putenv("DB_HOST=render-env.example");'
            . '\App\Config\Env::load(' . var_export($directory, true) . ', "base");'
            . 'echo \App\Config\Env::get("DB_HOST");';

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
            self::assertSame('render-env.example', $stdout);
        } finally {
            @unlink($directory . DIRECTORY_SEPARATOR . '.env');
            rmdir($directory);
        }
    }

    public function testParseFileHandlesCommentsQuotesEmptyAndExport(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'cinema-env-');
        self::assertIsString($file);
        file_put_contents($file, <<<'ENV'
# comment
FOO=bar
QUOTED="a b"
SINGLE='x y'
EMPTY=
export EXPORTED=value
INVALID LINE
ENV);

        try {
            $result = Env::parseFile($file);
        } finally {
            @unlink($file);
        }

        self::assertSame('bar', $result['FOO']);
        self::assertSame('a b', $result['QUOTED']);
        self::assertSame('x y', $result['SINGLE']);
        self::assertSame('', $result['EMPTY']);
        self::assertSame('value', $result['EXPORTED']);
        self::assertArrayNotHasKey('INVALID LINE', $result);
    }

    public function testParseFileReturnsEmptyArrayForMissingFile(): void
    {
        self::assertSame([], Env::parseFile(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'missing-env-file'));
    }
}
