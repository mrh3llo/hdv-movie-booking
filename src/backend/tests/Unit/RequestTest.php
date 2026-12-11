<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Support\ApiException;
use App\Support\Request;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    public function testInvalidJsonThrowsValidationError(): void
    {
        $request = new Request('POST', '/x', [], [], '{bad json', '127.0.0.1', 'test-request-1');

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(0);

        try {
            $request->json();
        } catch (ApiException $exception) {
            self::assertSame(400, $exception->status);
            self::assertSame('VALIDATION_ERROR', $exception->errorCode);
            throw $exception;
        }
    }

    public function testValidJsonIsDecodedOnce(): void
    {
        $request = new Request('POST', '/x', [], [], '{"name":"A"}', '127.0.0.1', 'test-request-1');

        self::assertSame(['name' => 'A'], $request->json());
        self::assertSame(['name' => 'A'], $request->json());
    }

    public function testEmptyBodyReturnsEmptyArray(): void
    {
        $request = new Request('GET', '/x', [], [], '', '127.0.0.1', 'test-request-1');

        self::assertSame([], $request->json());
    }

    public function testJsonListIsRejectedAtApiBoundary(): void
    {
        $this->expectException(ApiException::class);
        (new Request('POST', '/x', [], [], '[]', '127.0.0.1', 'test-request-1'))->json();
    }

    public function testUuidHasExpectedFormat(): void
    {
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            Request::uuid()
        );
    }
}
