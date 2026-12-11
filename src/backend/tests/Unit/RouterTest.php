<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Support\Request;
use App\Support\Response;
use App\Support\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testMatchesDynamicParameter(): void
    {
        $router = new Router();
        $router->get('/api/v1/movies/{id}', static function (Request $request, array $params): Response {
            return Response::data(['id' => $params['id']]);
        });

        $response = $router->dispatch($this->request('GET', '/api/v1/movies/abc-123'));

        self::assertSame(200, $response->status);
        self::assertSame('abc-123', $response->payload['data']['id']);
    }

    public function testUnknownPathReturns404(): void
    {
        $router = new Router();
        $router->get('/health', static fn (): Response => Response::data([]));

        $response = $router->dispatch($this->request('GET', '/missing'));

        self::assertSame(404, $response->status);
        self::assertSame('NOT_FOUND', $response->payload['error']['code']);
    }

    public function testWrongMethodReturns405WithAllowHeader(): void
    {
        $router = new Router();
        $router->get('/health', static fn (): Response => Response::data([]));

        $response = $router->dispatch($this->request('POST', '/health'));

        self::assertSame(405, $response->status);
        self::assertSame('METHOD_NOT_ALLOWED', $response->payload['error']['code']);
        self::assertSame('GET', $response->headers['Allow']);
    }

    public function testHeadUsesGetHandler(): void
    {
        $router = new Router();
        $router->get('/health', static fn (): Response => Response::data(['ok' => true]));

        $response = $router->dispatch($this->request('HEAD', '/health'));

        self::assertSame(200, $response->status);
        self::assertTrue($response->payload['data']['ok']);
    }

    private function request(string $method, string $path): Request
    {
        return new Request($method, $path, [], [], '', '127.0.0.1', 'test-request-1');
    }
}
