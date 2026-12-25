<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\ApiResponse;
use App\Services\AdminPostService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Admin API for Ambebi (/api/admin/ambebi...). Admins only (see config/routes.php).
 * JSON in and out, except uploads: multipart with one file in "photo".
 */
class AdminPostController
{
    public function __construct(private AdminPostService $posts) {}

    /** GET /api/admin/ambebi */
    public function list(Request $request, Response $response): Response
    {
        return ApiResponse::success($response, $this->posts->list());
    }

    /** GET /api/admin/ambebi/{id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        return ApiResponse::success($response, $this->posts->get((int)$args['id']));
    }

    /** POST /api/admin/ambebi {title_ka, title_en, body_ka, body_en, is_published, published_at} -> {id} */
    public function create(Request $request, Response $response): Response
    {
        $id = $this->posts->create((array)$request->getParsedBody());

        return ApiResponse::success($response, ['id' => $id], 201);
    }

    /** PUT /api/admin/ambebi/{id} (same fields as create) */
    public function update(Request $request, Response $response, array $args): Response
    {
        $this->posts->update((int)$args['id'], (array)$request->getParsedBody());

        return ApiResponse::success($response, $this->posts->get((int)$args['id']));
    }

    /** DELETE /api/admin/ambebi/{id} */
    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->posts->delete((int)$args['id']);

        return $response->withStatus(204);
    }

    /** POST /api/admin/ambebi/{id}/cover (multipart "photo") -> {url, thumb} */
    public function uploadCover(Request $request, Response $response, array $args): Response
    {
        $cover = $this->posts->setCover((int)$args['id'], $request->getUploadedFiles()['photo'] ?? null);

        return ApiResponse::success($response, $cover);
    }

    /** DELETE /api/admin/ambebi/{id}/cover */
    public function removeCover(Request $request, Response $response, array $args): Response
    {
        $this->posts->removeCover((int)$args['id']);

        return $response->withStatus(204);
    }

    /** POST /api/admin/ambebi/{id}/photos (multipart "photo") -> {id, url, thumb, caption_ka, caption_en} */
    public function addPhoto(Request $request, Response $response, array $args): Response
    {
        $photo = $this->posts->addPhoto((int)$args['id'], $request->getUploadedFiles()['photo'] ?? null);

        return ApiResponse::success($response, $photo, 201);
    }

    /** PUT /api/admin/ambebi/{id}/photos/{photoId} {caption_ka, caption_en} */
    public function updatePhoto(Request $request, Response $response, array $args): Response
    {
        $photo = $this->posts->updatePhoto((int)$args['id'], (int)$args['photoId'], (array)$request->getParsedBody());

        return ApiResponse::success($response, $photo);
    }

    /** DELETE /api/admin/ambebi/{id}/photos/{photoId} */
    public function deletePhoto(Request $request, Response $response, array $args): Response
    {
        $this->posts->deletePhoto((int)$args['id'], (int)$args['photoId']);

        return $response->withStatus(204);
    }
}
