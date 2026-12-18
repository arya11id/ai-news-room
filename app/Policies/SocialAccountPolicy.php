<?php

namespace App\Policies;

use App\Models\User;

class SocialAccountPolicy
{
    public function connect(User $actor): bool
    {
        return $actor->permits('social.connect');
    }
}
