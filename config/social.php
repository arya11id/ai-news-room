<?php

return [
    'auto_publish' => false,
    'public_base' => env('SOCIAL_OAUTH_PUBLIC_BASE_URL'),
    'hosts' => array_filter(array_map('trim', explode(',', (string) env('SOCIAL_OAUTH_ALLOWED_CALLBACK_HOSTS', '')))),
    'paths' => [
        'instagram' => '/oauth/instagram/callback',
        'facebook_page' => '/oauth/facebook/callback',
        'threads' => '/oauth/threads/callback',
        'tiktok' => '/oauth/tiktok/callback',
    ],
];
