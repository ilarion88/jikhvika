<?php

declare(strict_types=1);

namespace App\Services;

use App\Entities\PhotoEntity;
use App\Entities\PostEntity;
use App\Exceptions\NotFoundException;
use App\Helpers\Translator;
use App\Repositories\PostPhotoRepository;
use App\Repositories\PostRepositoryInterface;
use Throwable;

/**
 * Ambebi for the admin pages: both languages at once, drafts included, photo uploads.
 * Deleting a post or photo also deletes its files.
 */
class AdminPostService
{
    private const STORAGE = 'ambebi';

    public function __construct(
        private PostRepositoryInterface $posts,
        private PostPhotoRepository $photos,
        private ImageService $images,
        private ContentInput $input,
        private Translator $t,
    ) {}

    public function list(): array
    {
        return array_map(fn(array $row) => [
            'id'           => (int)$row['id'],
            'title_ka'     => $row['title_ka'],
            'title_en'     => $row['title_en'],
            'status'       => $row['status'],               // draft | scheduled | published
            'published_at' => $row['published_at'],
            'cover'        => ImageService::thumbUrl($row['cover_photo']),
            'photo_count'  => (int)$row['photo_count'],
        ], $this->posts->listAll());
    }

    public function get(int $id): array
    {
        $post = $this->find($id);

        return [
            'id'           => $post->id,
            'title_ka'     => $post->title['ka'],
            'title_en'     => $post->title['en'],
            'body_ka'      => $post->body['ka'],
            'body_en'      => $post->body['en'],
            'is_published' => $post->isPublished,
            // For <input type="datetime-local">
            'published_at' => $post->publishedAt ? substr(str_replace(' ', 'T', $post->publishedAt), 0, 16) : '',
            'cover'        => $post->coverPhoto ? ['url' => ImageService::url($post->coverPhoto), 'thumb' => ImageService::thumbUrl($post->coverPhoto)] : null,
            'photos'       => array_map([$this, 'photo'], $this->photos->listFor($post->id)),
        ];
    }

    /** @return int the new post's id */
    public function create(array $input): int
    {
        return $this->posts->insert($this->fields($input));
    }

    public function update(int $id, array $input): void
    {
        $this->find($id);
        $this->posts->change($id, $this->fields($input));
    }

    public function delete(int $id): void
    {
        $post = $this->find($id);
        $files = [$post->coverPhoto, ...$this->photos->pathsFor($id)];

        $this->posts->remove($id);

        foreach ($files as $file) {
            $this->images->delete($file);
        }
    }

    public function setCover(int $id, mixed $file): array
    {
        $post = $this->find($id);
        $path = $this->images->store($file, self::STORAGE);

        try {
            $this->posts->setCover($id, $path);
        } catch (Throwable $e) {
            $this->images->delete($path);
            throw $e;
        }

        $this->images->delete($post->coverPhoto);

        return ['url' => ImageService::url($path), 'thumb' => ImageService::thumbUrl($path)];
    }

    public function removeCover(int $id): void
    {
        $post = $this->find($id);
        $this->posts->setCover($id, null);
        $this->images->delete($post->coverPhoto);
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

    public function deletePhoto(int $id, int $photoId): void
    {
        $photo = $this->findPhoto($id, $photoId);
        $this->photos->remove($photoId);
        $this->images->delete($photo->path);
    }

    /**
     * Checked form fields -> table columns. Publishing without a date means "now".
     */
    private function fields(array $input): array
    {
        $titles = $this->input->text($input, 'title', 200);
        $bodies = $this->input->text($input, 'body', 100_000, true);
        $this->input->requireOne($titles, 'title');
        $published = $this->input->flag($input, 'is_published');
        $date = $this->input->dateTime($input, 'published_at');
        $this->input->finish();

        return $titles + $bodies + [
            'is_published' => $published ? 1 : 0,
            'published_at' => $date ?? ($published ? date('Y-m-d H:i:s') : null),
        ];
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

    private function find(int $id): PostEntity
    {
        return $this->posts->findAny($id) ?? throw new NotFoundException($this->t->get('notfound.post'));
    }

    private function findPhoto(int $id, int $photoId): PhotoEntity
    {
        $this->find($id);

        return $this->photos->findFor($id, $photoId) ?? throw new NotFoundException($this->t->get('notfound.photo'));
    }
}
