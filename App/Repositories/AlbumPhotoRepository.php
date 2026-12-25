<?php

declare(strict_types=1);

namespace App\Repositories;

class AlbumPhotoRepository extends PhotoRepository
{
    public function tableName(): string
    {
        return 'album_photos';
    }

    protected function ownerColumn(): string
    {
        return 'album_id';
    }
}
