<?php

namespace App\Policies;

use App\Models\PrivateUpload;
use App\Models\User;

class PrivateUploadPolicy
{
    public function create(User $actor): bool
    {
        return $actor->permits('media.upload');
    }

    public function view(User $actor, PrivateUpload $upload): bool
    {
        return $actor->id === $upload->user_id && $this->create($actor);
    }
}
