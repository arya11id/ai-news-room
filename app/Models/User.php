<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'last_login_at' => 'datetime'];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->withTimestamps();
    }

    public function permits(string $permission): bool
    {
        return $this->is_active && $this->roles()
            ->join('role_has_permissions as rp', 'rp.role_id', '=', 'roles.id')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('roles.guard_name', 'web')->where('p.guard_name', 'web')
            ->where('p.name', $permission)->exists();
    }
}
