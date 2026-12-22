<?php

namespace App\Domain\Social\Providers\Instagram;

use App\Domain\Social\Providers\MetaProvider;

abstract class InstagramOAuthProvider extends MetaProvider
{
    public const PLATFORM = 'instagram';
}
