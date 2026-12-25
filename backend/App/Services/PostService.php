<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\PhotoEntity;
use App\Entities\PostEntity;
use App\Exceptions\NotFoundException;
use App\Helpers\LanguageContext;
use App\Helpers\Translator;
use App\Repositories\PostRepositoryInterface;

/**
 * Ambebi for the public site, in the request language.
 * When a text is empty in that language, the other language's text is used.
 */
class PostService
{
    public const PER_PAGE = 10;
    private const EXCERPT_LENGTH = 220;

    public function __construct(
        private PostRepositoryInterface $posts,
        private LanguageContext $language,
        private Translator $t,
    ) {}

    public function listPublished(int $page): array
    {
        $total = $this->posts->countPublished();
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);

        $items = $this->posts->listPublished(self::PER_PAGE, ($page - 1) * self::PER_PAGE);

        return [
            'items' => array_map(fn(PostEntity $post) => [
                'id'           => $post->id,
                'title'        => $this->language->pick($post->title),
                'excerpt'      => $this->excerpt($this->language->pick($post->body)),
                'cover'        => ImageService::thumbUrl($post->coverPhoto),
                'published_at' => $post->publishedAt,
            ], $items),
            'page'  => $page,
            'pages' => $pages,
            'total' => $total,
        ];
    }

    /**
     * @throws NotFoundException
     */
    public function getPublished(int $id): array
    {
        $post = $this->find($id);

        return [
            'id'           => $post->id,
            'title'        => $this->language->pick($post->title),
            'body'         => $this->language->pick($post->body),
            'cover'        => ImageService::url($post->coverPhoto),
            'photos'       => array_map(fn(PhotoEntity $photo) => [
                'url'     => ImageService::url($photo->path),
                'thumb'   => ImageService::thumbUrl($photo->path),
                'caption' => $this->language->pick($photo->caption),
            ], $post->photos),
            'published_at' => $post->publishedAt,
        ];
    }

    /**
     * Title in the request language (for the page's <title>)
     *
     * @throws NotFoundException
     */
    public function title(int $id): string
    {
        return $this->language->pick($this->find($id)->title);
    }

    private function find(int $id): PostEntity
    {
        return $this->posts->findPublished($id) ?? throw new NotFoundException($this->t->get('notfound.post'));
    }

    private function excerpt(string $body): string
    {
        $text = trim((string)preg_replace('/\s+/u', ' ', $body));

        if (mb_strlen($text) <= self::EXCERPT_LENGTH) {
            return $text;
        }

        // Cut at the last whole word
        $cut = (string)preg_replace('/\s+\S*$/u', '', mb_substr($text, 0, self::EXCERPT_LENGTH));

        return rtrim($cut, " ,.;:-") . '…';
    }
}
