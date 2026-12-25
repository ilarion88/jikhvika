<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\ApiResponse;
use App\Services\PostService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Public Ambebi API. Language: ?lang=ka|en (see LanguageMiddleware).
 */
class PostController
{
    public function __construct(private PostService $posts) {}

    /**
     * GET /api/ambebi?page=1 -> {items: [{id, title, excerpt, cover, published_at}], page, pages, total}
     */
    public function list(Request $request, Response $response): Response
    {
        $page = (int)($request->getQueryParams()['page'] ?? 1);

        return ApiResponse::success($response, $this->posts->listPublished($page));
    }

    /**
     * GET /api/ambebi/{id} -> {id, title, body, cover, photos: [{url, caption}], published_at}
     */
    public function show(Request $request, Response $response, array $args): Response
    {
        return ApiResponse::success($response, $this->posts->getPublished((int)$args['id']));
    }
}
