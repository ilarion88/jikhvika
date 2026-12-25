<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\AlbumEntity;
use App\Entities\PhotoEntity;
use App\Exceptions\NotFoundException;
use App\Helpers\Translator;
use App\Repositories\AlbumPhotoRepository;
use App\Repositories\AlbumRepositoryInterface;
use Throwable;

/**
 * Albums for the admin pages: both languages at once, unpublished included, photo uploads.
 * Deleting an album or photo also deletes its files.
 */
class AdminAlbumService
{
    private const STORAGE = 'albums';

    public function __construct(
        private AlbumRepositoryInterface $albums,
        private AlbumPhotoRepository $photos,
        private ImageService $images,
        private ContentInput $input,
        private Translator $t,
    ) {}

    public function list(): array
    {
        return array_map(fn(AlbumEntity $album) => [
            'id'           => $album->id,
            'title_ka'     => $album->title['ka'],
            'title_en'     => $album->title['en'],
            'is_published' => $album->isPublished,
            'created_at'   => $album->createdAt,
            'cover'        => ImageService::thumbUrl($album->coverPath),
            'photo_count'  => $album->photoCount,
        ], $this->albums->listAll());
    }

    public function get(int $id): array
    {
        $album = $this->find($id);

        return [
            'id'             => $album->id,
            'title_ka'       => $album->title['ka'],
            'title_en'       => $album->title['en'],
            'place_ka'       => $album->place['ka'],
            'place_en'       => $album->place['en'],
            'is_published'   => $album->isPublished,
            'cover_photo_id' => $album->coverPhotoId,
            'photos'         => array_map([$this, 'photo'], $this->photos->listFor($album->id)),
        ];
    }

    /** @return int the new album's id */
    public function create(array $input): int
    {
        return $this->albums->insert($this->fields($input));
    }

    public function update(int $id, array $input): void
    {
        $this->find($id);
        $this->albums->change($id, $this->fields($input));
    }

    public function delete(int $id): void
    {
        $this->find($id);
        $files = $this->photos->pathsFor($id);

        $this->albums->remove($id);

        foreach ($files as $file) {
            $this->images->delete($file);
        }
    }

    /**
     * @param ?int $photoId - null = the first photo becomes the cover
     */
    public function setCover(int $id, ?int $photoId): void
    {
        if ($photoId !== null) {
            $this->findPhoto($id, $photoId);
        } else {
            $this->find($id);
        }

        $this->albums->setCover($id, $photoId);
    }

    public function addPhoto(int $id, mixed $file): array
    {
        $this->find($id);
        $path = $this->images->store($file, self::STORAGE);

        try {
            $photoId = $this->photos->add($id, $path);
        } catch (Throwable $e) {
            $this->images->delete($path);
            throw $e;
        }

        return $this->photo($this->photos->findFor($id, $photoId));
    }

    public function updatePhoto(int $id, int $photoId, array $input): array
    {
        $this->findPhoto($id, $photoId);

        $captions = $this->input->text($input, 'caption', 255);
        $this->input->finish();

        $this->photos->updateCaptions($photoId, $captions['caption_ka'], $captions['caption_en']);

        return $this->photo($this->photos->findFor($id, $photoId));
    }

    /** If it was the cover, the first photo becomes the cover (foreign key ON DELETE SET NULL) */
    public function deletePhoto(int $id, int $photoId): void
    {
        $photo = $this->findPhoto($id, $photoId);
        $this->photos->remove($photoId);
        $this->images->delete($photo->path);
    }

    private function fields(array $input): array
    {
        $titles = $this->input->text($input, 'title', 200);
        $places = $this->input->text($input, 'place', 200);
        $this->input->requireOne($titles, 'title');
        $published = $this->input->flag($input, 'is_published');
        $this->input->finish();

        return $titles + $places + ['is_published' => $published ? 1 : 0];
    }

    private function photo(PhotoEntity $photo): array
    {
        return [
            'id'         => $photo->id,
            'url'        => ImageService::url($photo->path),
            'thumb'      => ImageService::thumbUrl($photo->path),
            'caption_ka' => $photo->caption['ka'],
            'caption_en' => $photo->caption['en'],
        ];
    }

    private function find(int $id): AlbumEntity
    {
        return $this->albums->findAny($id) ?? throw new NotFoundException($this->t->get('notfound.album'));
    }

    private function findPhoto(int $id, int $photoId): PhotoEntity
    {
        $this->find($id);

        return $this->photos->findFor($id, $photoId) ?? throw new NotFoundException($this->t->get('notfound.photo'));
    }
}
