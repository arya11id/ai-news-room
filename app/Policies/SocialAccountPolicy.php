<?php

namespace App\Policies;

use App\Models\User;

class SocialAccountPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->permits('social.view');
    }

    public function disconnect(User $actor): bool
    {
        return $actor->permits('social.disconnect');
    }

    public function connect(User $actor): bool
    {
        return $actor->permits('social.connect');
    }
}
