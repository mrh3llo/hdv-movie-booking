<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\Request;
use App\Support\Response;

final class ApiInfoController
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(private readonly array $config)
    {
    }

    public function show(Request $request): Response
    {
        return Response::data([
            'name' => $this->config['app']['name'],
            'version' => $this->config['app']['version'],
            'environment' => $this->config['app']['env'],
            'basePath' => '/api/v1',
            'endpoints' => [
                'health' => '/health',
                'movies' => '/api/v1/movies (Phase 03)',
                'cinemas' => '/api/v1/cinemas (Phase 03)',
                'screenings' => '/api/v1/screenings (Phase 03)',
                'auth' => '/api/v1/auth/* (Phase 02)',
            ],
            'time' => gmdate('Y-m-d\TH:i:s\Z'),
        ]);
    }
}
