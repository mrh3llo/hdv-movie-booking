<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\CatalogService;
use App\Support\ApiException;
use App\Support\Request;
use App\Support\Response;

final class CatalogController
{
    public function __construct(private readonly CatalogService $catalog)
    {
    }

    public function movies(Request $request): Response
    {
        $result = $this->catalog->movies($request->query());
        return Response::data($result['items'], 200, $result['meta']);
    }

    public function movie(Request $request, array $params): Response
    {
        return Response::data($this->catalog->movie($this->id($params)));
    }

    public function genres(Request $request): Response
    {
        return Response::data($this->catalog->genres());
    }

    public function cinemas(Request $request): Response
    {
        return Response::data($this->catalog->cinemas($request->query()));
    }

    public function cinema(Request $request, array $params): Response
    {
        return Response::data($this->catalog->cinema($this->id($params)));
    }

    public function screenings(Request $request): Response
    {
        return Response::data($this->catalog->screenings($request->query()));
    }

    public function screeningSeats(Request $request, array $params): Response
    {
        return Response::data($this->catalog->screeningSeats($this->id($params)));
    }

    private function id(array $params): string
    {
        $id = (string) ($params['id'] ?? '');
        if ($id === '') {
            throw ApiException::badRequest('Thiếu định danh.');
        }
        return $id;
    }
}
