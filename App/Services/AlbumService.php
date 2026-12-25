<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\AlbumEntity;
use App\Entities\PhotoEntity;
use App\Exceptions\NotFoundException;
use App\Helpers\LanguageContext;
use App\Helpers\Translator;
use App\Repositories\AlbumPhotoRepository;
use App\Repositories\AlbumRepositoryInterface;

/**
 * Albums for the public site, in the request language (empty texts fall back to the other language).
 * Only published albums that have photos.
 */
class AlbumService
{
    public function __construct(
        private AlbumRepositoryInterface $albums,
        private AlbumPhotoRepository $photos,
        private LanguageContext $language,
        private Translator $t,
    ) {}

    public function listPublished(): array
    {
        return array_map(fn(AlbumEntity $album) => [
            'id'          => $album->id,
            'title'       => $this->language->pick($album->title),
            'place'       => $this->language->pick($album->place),
            'cover'       => ImageService::thumbUrl($album->coverPath),
            'photo_count' => $album->photoCount,
        ], $this->albums->listPublished());
    }

    /**
     * @throws NotFoundException
     */
    public function getPublished(int $id): array
    {
        $album = $this->find($id);

        return [
            'id'     => $album->id,
            'title'  => $this->language->pick($album->title),
            'place'  => $this->language->pick($album->place),
            'photos' => array_map(fn(PhotoEntity $photo) => [
                'url'     => ImageService::url($photo->path),
                'thumb'   => ImageService::thumbUrl($photo->path),
                'caption' => $this->language->pick($photo->caption),
            ], $this->photos->listFor($album->id)),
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

    private function find(int $id): AlbumEntity
    {
        return $this->albums->findPublished($id) ?? throw new NotFoundException($this->t->get('notfound.album'));
    }
}
