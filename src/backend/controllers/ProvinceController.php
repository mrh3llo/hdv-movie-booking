<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ProvinceSyncService;
use App\Support\Request;
use App\Support\Response;

final class ProvinceController
{
    public function __construct(private readonly ProvinceSyncService $provinces)
    {
    }

    public function index(Request $request): Response
    {
        $provinces = $this->provinces->listActive();

        return Response::data($provinces, 200, ['total' => count($provinces)]);
    }
}
