<?php

declare(strict_types=1);

use App\Controllers\AdminAlbumController;
use App\Controllers\AdminDashboardController;
use App\Controllers\AdminPostController;
use App\Controllers\AlbumController;
use App\Controllers\PageController;
use App\Controllers\PostController;
use App\Controllers\UserController;
use App\Enums\Role;
use App\Helpers\ApiResponse;
use App\Helpers\LanguageContext;
use App\Helpers\Translator;
use App\Middleware\AuthMiddleware;
use App\Middleware\LanguageMiddleware;
use App\Middleware\PathLanguageMiddleware;
use App\Middleware\RateLimitMiddleware;
use App\Middleware\RequestLoggerMiddleware;
use App\Middleware\RoleMiddleware;
use App\Services\RateLimiter;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

$limiter = $app->getContainer()->get(RateLimiter::class);
$translator = $app->getContainer()->get(Translator::class);

$generalLimit = new RateLimitMiddleware($limiter, $translator, 'api',
    (int)($_ENV['RATE_LIMIT_MAX'] ?? 120), (int)($_ENV['RATE_LIMIT_WINDOW'] ?? 60));

// Stricter: slows down password and code guessing
$authLimit = new RateLimitMiddleware($limiter, $translator, 'auth',
    (int)($_ENV['AUTH_LIMIT_MAX'] ?? 10), (int)($_ENV['AUTH_LIMIT_WINDOW'] ?? 900));

/*
|--------------------------------------------------------------------------
| Pages (HTML views)
|--------------------------------------------------------------------------
| Georgian without a prefix ("/ambebi"), other languages with one ("/en/ambebi").
| Static files (CSS, JS, images) never reach PHP: Caddy serves them from ilia-homepage/.
*/
$pages = function (RouteCollectorProxy $page) {
    $page->get('[/]', [PageController::class, 'home']);
    $page->get('/projects', [PageController::class, 'projects']);
    $page->get('/albums', [PageController::class, 'albums']);
    $page->get('/albums/{id:[0-9]+}', [PageController::class, 'album']);
    $page->get('/ambebi', [PageController::class, 'ambebi']);
    $page->get('/ambebi/{id:[0-9]+}', [PageController::class, 'ambebiPost']);

    // Admin. The pages themselves are public HTML; their data comes from the protected API.
    $page->get('/admin[/]', [PageController::class, 'admin']);
    $page->get('/admin/login', [PageController::class, 'adminLogin']);
    $page->get('/admin/ambebi', [PageController::class, 'adminPosts']);
    $page->get('/admin/ambebi/{id:new|[0-9]+}', [PageController::class, 'adminPostEdit']);
    $page->get('/admin/albums', [PageController::class, 'adminAlbums']);
    $page->get('/admin/albums/{id:new|[0-9]+}', [PageController::class, 'adminAlbumEdit']);
};

$app->group('', $pages)->add(PathLanguageMiddleware::class);

foreach (LanguageContext::SUPPORTED as $lang) {
    if ($lang !== LanguageContext::DEFAULT) {
        $app->group("/{$lang}", $pages)->add(PathLanguageMiddleware::class);
    }
}

/*
|--------------------------------------------------------------------------
| API (JSON)
|--------------------------------------------------------------------------
*/
$app->group('/api', function (RouteCollectorProxy $api) use ($generalLimit, $authLimit) {

    /*
    |----------------------------------------------------------------------
    | Public Routes
    |----------------------------------------------------------------------
    */
    $api->get('/health', function (Request $request, Response $response) {
        return ApiResponse::success($response, ['status' => 'ok']);
    })->setName('health');

    // Login: 1. username + password -> SMS code, 2. code -> access token (+ refresh cookie)
    $api->group('/auth', function (RouteCollectorProxy $auth) {
        $auth->post('/login', [UserController::class, 'login'])->setName('auth.login');
        $auth->post('/verify', [UserController::class, 'verify'])->setName('auth.verify');
    })->add($authLimit);

    // Every admin page load refreshes, so these get the normal limit. They need the random
    // 64-character cookie from a login, so there's nothing to guess.
    $api->group('/auth', function (RouteCollectorProxy $auth) {
        $auth->post('/refresh', [UserController::class, 'refresh'])->setName('auth.refresh');
        $auth->post('/logout', [UserController::class, 'logout'])->setName('auth.logout');
    })->add($generalLimit);

    // --- Public site content. Language: ?lang=ka|en ---
    $api->group('', function (RouteCollectorProxy $public) {
        $public->get('/ambebi', [PostController::class, 'list'])->setName('public.ambebi.index');
        $public->get('/ambebi/{id:[0-9]+}', [PostController::class, 'show'])->setName('public.ambebi.show');
        $public->get('/albums', [AlbumController::class, 'list'])->setName('public.albums.index');
        $public->get('/albums/{id:[0-9]+}', [AlbumController::class, 'show'])->setName('public.albums.show');
    })->add($generalLimit);

    /*
    |----------------------------------------------------------------------
    | Protected Routes
    |----------------------------------------------------------------------
    */
    $api->group('', function (RouteCollectorProxy $protected) {

        $protected->get('/me', [UserController::class, 'me'])->setName('me.show');

        // --- Admin (admins only). Uploads: multipart, one file in "photo"; the rest JSON. ---
        $protected->group('/admin', function (RouteCollectorProxy $admin) {

            $admin->get('/stats', [AdminDashboardController::class, 'stats'])->setName('admin.stats');

            $admin->get('/ambebi', [AdminPostController::class, 'list'])->setName('admin.ambebi.index');
            $admin->post('/ambebi', [AdminPostController::class, 'create'])->setName('admin.ambebi.create');
            $admin->get('/ambebi/{id:[0-9]+}', [AdminPostController::class, 'show'])->setName('admin.ambebi.show');
            $admin->put('/ambebi/{id:[0-9]+}', [AdminPostController::class, 'update'])->setName('admin.ambebi.update');
            $admin->delete('/ambebi/{id:[0-9]+}', [AdminPostController::class, 'delete'])->setName('admin.ambebi.delete');
            $admin->post('/ambebi/{id:[0-9]+}/cover', [AdminPostController::class, 'uploadCover'])->setName('admin.ambebi.cover');
            $admin->delete('/ambebi/{id:[0-9]+}/cover', [AdminPostController::class, 'removeCover'])->setName('admin.ambebi.cover.delete');
            $admin->post('/ambebi/{id:[0-9]+}/photos', [AdminPostController::class, 'addPhoto'])->setName('admin.ambebi.photos.add');
            $admin->put('/ambebi/{id:[0-9]+}/photos/{photoId:[0-9]+}', [AdminPostController::class, 'updatePhoto'])->setName('admin.ambebi.photos.update');
            $admin->delete('/ambebi/{id:[0-9]+}/photos/{photoId:[0-9]+}', [AdminPostController::class, 'deletePhoto'])->setName('admin.ambebi.photos.delete');

            $admin->get('/albums', [AdminAlbumController::class, 'list'])->setName('admin.albums.index');
            $admin->post('/albums', [AdminAlbumController::class, 'create'])->setName('admin.albums.create');
            $admin->get('/albums/{id:[0-9]+}', [AdminAlbumController::class, 'show'])->setName('admin.albums.show');
            $admin->put('/albums/{id:[0-9]+}', [AdminAlbumController::class, 'update'])->setName('admin.albums.update');
            $admin->delete('/albums/{id:[0-9]+}', [AdminAlbumController::class, 'delete'])->setName('admin.albums.delete');
            $admin->put('/albums/{id:[0-9]+}/cover', [AdminAlbumController::class, 'setCover'])->setName('admin.albums.cover');
            $admin->post('/albums/{id:[0-9]+}/photos', [AdminAlbumController::class, 'addPhoto'])->setName('admin.albums.photos.add');
            $admin->put('/albums/{id:[0-9]+}/photos/{photoId:[0-9]+}', [AdminAlbumController::class, 'updatePhoto'])->setName('admin.albums.photos.update');
            $admin->delete('/albums/{id:[0-9]+}/photos/{photoId:[0-9]+}', [AdminAlbumController::class, 'deletePhoto'])->setName('admin.albums.photos.delete');

        })->add(new RoleMiddleware([Role::ADMIN]));

    })->add(AuthMiddleware::class)->add($generalLimit);

})->add(LanguageMiddleware::class)->add(RequestLoggerMiddleware::class);
