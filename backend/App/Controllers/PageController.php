<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\NotFoundException;
use App\Helpers\Translator;
use App\Helpers\View;
use App\Services\AlbumService;
use App\Services\PostService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;

/**
 * The pages. Each renders a view (views/pages/*.php); the pages' scripts load
 * their content from the API.
 */
class PageController
{
    // Every admin page: its own layout (views/admin-layout.php), kept out of search engines,
    // run by admin.js (+ its own script). 'section' marks the active sidebar item.
    private const ADMIN = ['noindex' => true, 'layout' => 'admin-layout'];

    public function __construct(
        private View $view,
        private Translator $t,
        private PostService $posts,
        private AlbumService $albums,
    ) {}

    public function home(Request $request, Response $response): Response
    {
        return $this->view->render($request, $response, 'home', ['nav' => 'home']);
    }

    public function projects(Request $request, Response $response): Response
    {
        return $this->view->render($request, $response, 'projects', [
            'nav'   => 'projects',
            'title' => $this->t->get('nav.projects'),
        ]);
    }

    public function albums(Request $request, Response $response): Response
    {
        return $this->view->render($request, $response, 'albums', [
            'nav'     => 'albums',
            'title'   => $this->t->get('nav.albums'),
            'scripts' => ['/albums.js'],
        ]);
    }

    public function album(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];

        try {
            $title = $this->albums->title($id);
        } catch (NotFoundException) {
            throw new HttpNotFoundException($request);
        }

        return $this->view->render($request, $response, 'album', [
            'nav'     => 'albums',
            'title'   => $title,
            'albumId' => $id,
            'scripts' => ['/albums.js'],
        ]);
    }

    public function ambebi(Request $request, Response $response): Response
    {
        return $this->view->render($request, $response, 'ambebi', [
            'nav'     => 'ambebi',
            'title'   => $this->t->get('nav.ambebi'),
            'scripts' => ['/ambebi.js'],
        ]);
    }

    public function ambebiPost(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];

        try {
            $title = $this->posts->title($id);
        } catch (NotFoundException) {
            throw new HttpNotFoundException($request);
        }

        return $this->view->render($request, $response, 'ambebi-post', [
            'nav'     => 'ambebi',
            'title'   => $title,
            'postId'  => $id,
            'scripts' => ['/ambebi.js'],
        ]);
    }

    /*
    | Admin pages. The HTML is the same for everyone; admin.js sends visitors who
    | aren't logged in to the login page, and all data comes from the protected API.
    */

    public function adminLogin(Request $request, Response $response): Response
    {
        return $this->view->render($request, $response, 'admin-login', self::ADMIN + [
            'bare'    => true,   // no sidebar or top bar: just the login box
            'title'   => $this->t->get('admin.login_title'),
            'scripts' => ['/admin.js'],
        ]);
    }

    public function admin(Request $request, Response $response): Response
    {
        return $this->view->render($request, $response, 'admin', self::ADMIN + [
            'section' => 'dashboard',
            'title'   => $this->t->get('admin.dashboard'),
            'scripts' => ['/admin.js', '/admin-dashboard.js'],
        ]);
    }

    public function adminPosts(Request $request, Response $response): Response
    {
        return $this->view->render($request, $response, 'admin-posts', self::ADMIN + [
            'section' => 'ambebi',
            'title'   => $this->t->get('admin.ambebi_title'),
            'scripts' => ['/admin.js', '/admin-ambebi.js'],
        ]);
    }

    public function adminPostEdit(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'] === 'new' ? null : (int)$args['id'];

        return $this->view->render($request, $response, 'admin-post-edit', self::ADMIN + [
            'section' => 'ambebi',
            'title'   => $this->t->get($id ? 'admin.edit_post' : 'admin.new_post'),
            'postId'  => $id,
            'scripts' => ['/admin.js', '/admin-ambebi.js'],
        ]);
    }

    public function adminAlbums(Request $request, Response $response): Response
    {
        return $this->view->render($request, $response, 'admin-albums', self::ADMIN + [
            'section' => 'albums',
            'title'   => $this->t->get('admin.albums_title'),
            'scripts' => ['/admin.js', '/admin-albums.js'],
        ]);
    }

    public function adminAlbumEdit(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'] === 'new' ? null : (int)$args['id'];

        return $this->view->render($request, $response, 'admin-album-edit', self::ADMIN + [
            'section' => 'albums',
            'title'   => $this->t->get($id ? 'admin.edit_album' : 'admin.new_album'),
            'albumId' => $id,
            'scripts' => ['/admin.js', '/admin-albums.js'],
        ]);
    }
}
