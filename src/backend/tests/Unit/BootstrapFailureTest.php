<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class BootstrapFailureTest extends TestCase
{
    public function testStartupFailureIsLoggedAndReturnedAsSanitizedJson(): void
    {
        $publicIndex = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'index.php';
        $code = 'putenv("APP_ENV=production");'
            . 'putenv("DB_HOST=invalid.example");'
            . 'putenv("DB_PORT=5432");'
            . 'putenv("DB_DATABASE=postgres");'
            . 'putenv("DB_USERNAME=invalid");'
            . 'putenv("DB_PASSWORD=not-a-real-password");'
            . 'putenv("DB_SSLMODE=require");'
            . 'putenv("MAIN_TARGET_FINGERPRINT=");'
            . 'require ' . var_export($publicIndex, true) . ';'
            . 'echo "\nHTTP_STATUS=" . http_response_code();';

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
        [$responseBody, $status] = explode("\nHTTP_STATUS=", (string) $stdout, 2);
        $response = json_decode($responseBody, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('503', $status);
        self::assertSame('DATABASE_UNAVAILABLE', $response['error']['code']);
        self::assertSame('Dịch vụ cơ sở dữ liệu tạm thời không khả dụng.', $response['error']['message']);
        self::assertStringNotContainsString('not-a-real-password', (string) $stdout);
        self::assertStringContainsString('unhandled_exception', (string) $stderr);
        self::assertStringContainsString('"category":"DB_CONFIG_INVALID"', (string) $stderr);
        self::assertStringContainsString('"reason":"unsupported_host"', (string) $stderr);
        self::assertStringContainsString('"exception":"App\\\\Support\\\\DatabaseException"', (string) $stderr);
        self::assertStringContainsString('"file":"Database.php"', (string) $stderr);
    }
}
