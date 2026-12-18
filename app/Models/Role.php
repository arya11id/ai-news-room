<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public const GRANTS = [
        'Admin' => ['team.manage', 'social.view', 'social.connect', 'social.disconnect', 'media.upload'],
        'Social Media' => ['social.view', 'media.upload'],
        'KOL Specialist' => [],
        'Viewer' => [],
    ];
}
