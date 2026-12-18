<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialAuthGrant extends Model
{
    protected $hidden = ['access_token_encrypted', 'refresh_token_encrypted'];

    protected function casts(): array
    {
        return ['access_token_encrypted' => 'encrypted', 'refresh_token_encrypted' => 'encrypted', 'scopes' => 'array'];
    }
}
