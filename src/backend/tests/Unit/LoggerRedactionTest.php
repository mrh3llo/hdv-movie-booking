<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Support\Logger;
use PHPUnit\Framework\TestCase;

final class LoggerRedactionTest extends TestCase
{
    public function testRedactsSensitiveKeysRecursively(): void
    {
        $redacted = Logger::redact([
            'password' => 'secret',
            'nested' => [
                'authorization' => 'Bearer abc',
                'token_hash' => 'abc',
                'safe' => 'visible',
            ],
            'user' => 'A',
        ]);

        self::assertSame('[REDACTED]', $redacted['password']);
        self::assertSame('[REDACTED]', $redacted['nested']['authorization']);
        self::assertSame('[REDACTED]', $redacted['nested']['token_hash']);
        self::assertSame('visible', $redacted['nested']['safe']);
        self::assertSame('A', $redacted['user']);
    }
}
