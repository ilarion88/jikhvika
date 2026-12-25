<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\ApiResponse;
use App\Services\AdminAlbumService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Admin API for albums (/api/admin/albums...). Admins only (see config/routes.php).
 * JSON in and out, except uploads: multipart with one file in "photo".
 */
class AdminAlbumController
{
    public function __construct(private AdminAlbumService $albums) {}

    /** GET /api/admin/albums */
    public function list(Request $request, Response $response): Response
    {
        return ApiResponse::success($response, $this->albums->list());
    }

    /** GET /api/admin/albums/{id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        return ApiResponse::success($response, $this->albums->get((int)$args['id']));
    }

    /** POST /api/admin/albums {title_ka, title_en, place_ka, place_en, is_published} -> {id} */
    public function create(Request $request, Response $response): Response
    {
        $id = $this->albums->create((array)$request->getParsedBody());

        return ApiResponse::success($response, ['id' => $id], 201);
    }

    /** PUT /api/admin/albums/{id} (same fields as create) */
    public function update(Request $request, Response $response, array $args): Response
    {
        $this->albums->update((int)$args['id'], (array)$request->getParsedBody());

        return ApiResponse::success($response, $this->albums->get((int)$args['id']));
    }

    /** DELETE /api/admin/albums/{id} */
    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->albums->delete((int)$args['id']);

        return $response->withStatus(204);
    }

    /** PUT /api/admin/albums/{id}/cover {photo_id} (null = the first photo) */
    public function setCover(Request $request, Response $response, array $args): Response
    {
        $photoId = ((array)$request->getParsedBody())['photo_id'] ?? null;

        $this->albums->setCover((int)$args['id'], is_numeric($photoId) ? (int)$photoId : null);

        return ApiResponse::success($response, $this->albums->get((int)$args['id']));
    }

    /** POST /api/admin/albums/{id}/photos (multipart "photo") -> {id, url, thumb, caption_ka, caption_en} */
    public function addPhoto(Request $request, Response $response, array $args): Response
    {
        $photo = $this->albums->addPhoto((int)$args['id'], $request->getUploadedFiles()['photo'] ?? null);

        return ApiResponse::success($response, $photo, 201);
    }

    /** PUT /api/admin/albums/{id}/photos/{photoId} {caption_ka, caption_en} */
    public function updatePhoto(Request $request, Response $response, array $args): Response
    {
        $photo = $this->albums->updatePhoto((int)$args['id'], (int)$args['photoId'], (array)$request->getParsedBody());

        return ApiResponse::success($response, $photo);
    }

    /** DELETE /api/admin/albums/{id}/photos/{photoId} */
    public function deletePhoto(Request $request, Response $response, array $args): Response
    {
        $this->albums->deletePhoto((int)$args['id'], (int)$args['photoId']);

        return $response->withStatus(204);
    }
}
