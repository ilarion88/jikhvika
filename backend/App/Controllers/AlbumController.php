<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\ApiResponse;
use App\Services\AlbumService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Public albums API. Language: ?lang=ka|en (see LanguageMiddleware).
 */
class AlbumController
{
    public function __construct(private AlbumService $albums) {}

    /**
     * GET /api/albums -> [{id, title, place, cover (thumbnail URL), photo_count}]
     */
    public function list(Request $request, Response $response): Response
    {
        return ApiResponse::success($response, $this->albums->listPublished());
    }

    /**
     * GET /api/albums/{id} -> {id, title, place, photos: [{url, thumb, caption}]}
     */
    public function show(Request $request, Response $response, array $args): Response
    {
        return ApiResponse::success($response, $this->albums->getPublished((int)$args['id']));
    }
}
