<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Support\DatabaseException;
use PDOException;
use PHPUnit\Framework\TestCase;

final class DatabaseExceptionTest extends TestCase
{
    /**
     * @dataProvider connectionFailureCases
     */
    public function testConnectionErrorsAreClassifiedWithoutLoggingOriginalMessage(
        string $message,
        string $expectedCategory
    ): void {
        $pdoException = new PDOException($message);
        $pdoException->errorInfo = ['08006', 7, $message];

        $exception = DatabaseException::fromPdoException($pdoException, true);
        $diagnostic = $exception->diagnosticContext();

        self::assertSame($expectedCategory, $diagnostic['category']);
        self::assertSame(PDOException::class, $diagnostic['originalExceptionClass']);
        self::assertSame('08006', $diagnostic['sqlState']);
        self::assertStringNotContainsString('hidden-host.example', json_encode($diagnostic));
        self::assertStringNotContainsString('hidden-password', json_encode($diagnostic));
    }

    public static function connectionFailureCases(): array
    {
        return [
            'dns' => [
                'could not translate host name "hidden-host.example": Name or service not known',
                DatabaseException::DNS_FAILURE,
            ],
            'timeout' => [
                'connection timed out for host hidden-host.example',
                DatabaseException::CONNECTION_TIMEOUT,
            ],
            'authentication' => [
                'password authentication failed for user hidden-password',
                DatabaseException::AUTH_FAILED,
            ],
            'tls' => [
                'SSL certificate verify failed for host hidden-host.example',
                DatabaseException::TLS_FAILURE,
            ],
            'connection' => [
                'connection refused by host hidden-host.example',
                DatabaseException::CONNECTION_FAILED,
            ],
        ];
    }

    public function testQueryFailureKeepsOnlyValidatedSqlState(): void
    {
        $pdoException = new PDOException('query failed with hidden-password');
        $pdoException->errorInfo = ['42P01', 7, 'query failed'];

        $diagnostic = DatabaseException::fromPdoException($pdoException, false)->diagnosticContext();

        self::assertSame(DatabaseException::QUERY_FAILED, $diagnostic['category']);
        self::assertSame('42P01', $diagnostic['sqlState']);
        self::assertStringNotContainsString('hidden-password', json_encode($diagnostic));
    }
}
