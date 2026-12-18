<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->permits('team.manage');
    }

    public function update(User $actor, User $target): bool
    {
        return ! $actor->is($target) && $this->viewAny($actor);
    }
}
