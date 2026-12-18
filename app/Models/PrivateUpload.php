<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrivateUpload extends Model
{
    protected $hidden = ['path', 'sha256'];
}
