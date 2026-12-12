<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Support\Database;
use App\Support\Logger;
use App\Support\Request;
use App\Support\Router;
use PHPUnit\Framework\TestCase;

final class HealthRouteTest extends TestCase
{
    public function testHealthEndpointsAreRegisteredAtRootAndVersionedPaths(): void
    {
        $router = new Router();
        $registerRoutes = require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'api.php';
        $registerRoutes(
            $router,
            ['app' => ['version' => 'test', 'env' => 'production']],
            $this->database(),
            new Logger(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cinema-health-test-logs', 'error')
        );

        foreach (['/health', '/api/v1/health'] as $path) {
            $response = $router->dispatch(new Request('POST', $path, [], [], '', '127.0.0.1', 'health-test-request'));
            self::assertSame(405, $response->status);
            self::assertSame('GET', $response->headers['Allow']);
        }
    }

    private function database(): Database
    {
        $config = [
            'host' => 'db.unit-test.supabase.co',
            'port' => 5432,
            'database' => 'postgres',
            'username' => 'postgres',
            'password' => 'not-a-real-password',
            'sslmode' => 'require',
        ];
        $config['approved_target_hash'] = Database::targetFingerprint($config);

        return new Database($config, 'production');
    }
}
