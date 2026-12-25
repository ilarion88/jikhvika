<?php

declare(strict_types=1);

namespace App\Repositories;

class PostPhotoRepository extends PhotoRepository
{
    public function tableName(): string
    {
        return 'post_photos';
    }

    protected function ownerColumn(): string
    {
        return 'post_id';
    }
}
