<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Support\Response;
use PHPUnit\Framework\TestCase;

final class ResponseTest extends TestCase
{
    public function testDataEnvelopeWithMeta(): void
    {
        $response = Response::data([['id' => 1]], 200, ['page' => 1]);

        self::assertSame(200, $response->status);
        self::assertSame([['id' => 1]], $response->payload['data']);
        self::assertSame(['page' => 1], $response->payload['meta']);
    }

    public function testErrorEnvelopeOmitsDetailsWhenNull(): void
    {
        $response = Response::error(404, 'NOT_FOUND', 'Không tìm thấy.');

        self::assertSame(404, $response->status);
        self::assertSame('NOT_FOUND', $response->payload['error']['code']);
        self::assertArrayNotHasKey('details', $response->payload['error']);
    }

    public function testErrorEnvelopeIncludesDetails(): void
    {
        $response = Response::error(409, 'SEAT_UNAVAILABLE', 'Ghế đã bán.', [['seatId' => 'x']]);

        self::assertSame([['seatId' => 'x']], $response->payload['error']['details']);
    }

    public function testNoContentHasNullPayload(): void
    {
        $response = Response::noContent();

        self::assertSame(204, $response->status);
        self::assertNull($response->payload);
    }
}
