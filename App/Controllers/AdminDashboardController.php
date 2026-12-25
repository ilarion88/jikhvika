<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\ApiResponse;
use App\Services\AdminDashboardService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Admin dashboard API. Admins only (see config/routes.php).
 */
class AdminDashboardController
{
    public function __construct(private AdminDashboardService $dashboard) {}

    /**
     * GET /api/admin/stats -> {posts: {published, draft, scheduled}, albums: {total, visible}, photos: {albums, ambebi}}
     */
    public function stats(Request $request, Response $response): Response
    {
        return ApiResponse::success($response, $this->dashboard->stats());
    }
}
