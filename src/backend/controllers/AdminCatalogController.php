<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\AdminCatalogService;
use App\Services\AuthService;
use App\Support\Request;
use App\Support\Response;

final class AdminCatalogController
{
    public function __construct(
        private readonly AdminCatalogService $catalog,
        private readonly AuthService $auth
    ) {
    }

    public function genres(Request $request, array $params): Response
    {
        $this->admin($request);
        $result = $this->catalog->genres($request->json(), $request->method(), $params['id'] ?? null);
        return $request->method() === 'GET'
            ? Response::data($result)
            : Response::data($result, $request->method() === 'POST' ? 201 : 200);
    }

    public function movies(Request $request, array $params): Response
    {
        $this->admin($request);
        $result = $this->catalog->movies($request->json(), $request->method(), $params['id'] ?? null);
        if ($request->method() === 'GET' && isset($result['meta'])) {
            return Response::data($result['items'], 200, $result['meta']);
        }
        return Response::data($result, $request->method() === 'POST' ? 201 : 200);
    }

    public function cinemas(Request $request, array $params): Response
    {
        $this->admin($request);
        $result = $this->catalog->cinemas($request->json(), $request->method(), $params['id'] ?? null);
        return Response::data($result, $request->method() === 'POST' ? 201 : 200);
    }

    public function auditoriums(Request $request, array $params): Response
    {
        $this->admin($request);
        $result = $this->catalog->auditoriums($request->json(), $request->method(), $params['id'] ?? null);
        return Response::data($result, $request->method() === 'POST' ? 201 : 200);
    }

    public function seatTypes(Request $request, array $params): Response
    {
        $this->admin($request);
        $result = $this->catalog->seatTypes($request->json(), $request->method(), $params['id'] ?? null);
        return Response::data($result, $request->method() === 'POST' ? 201 : 200);
    }

    public function seats(Request $request, array $params): Response
    {
        $this->admin($request);
        $result = $this->catalog->seats($request->json(), $request->method(), $params['id'] ?? null);
        return Response::data($result, $request->method() === 'POST' ? 201 : 200);
    }

    public function screenings(Request $request, array $params): Response
    {
        $this->admin($request);
        $result = $this->catalog->screenings($request->json(), $request->method(), $params['id'] ?? null);
        return Response::data($result, $request->method() === 'POST' ? 201 : 200);
    }

    public function policies(Request $request, array $params): Response
    {
        $this->admin($request);
        $result = $this->catalog->policies($request->json(), $request->method(), $params['id'] ?? null);
        return Response::data($result, $request->method() === 'POST' ? 201 : 200);
    }

    private function admin(Request $request): void
    {
        AuthMiddleware::requireRole(AuthMiddleware::requireUser($request, $this->auth), ['ADMIN', 'STAFF']);
    }
}
