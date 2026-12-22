<?php

$direct = env('INSTAGRAM_ENABLED', false) === true;

return [
    'auto_publish' => false,
    'facebook_page' => [
        'enabled' => env('META_FACEBOOK_ENABLED', false),
        'app_id' => env('META_FACEBOOK_APP_ID'),
        'secret' => env('META_FACEBOOK_APP_SECRET'),
        'config_id' => env('META_FACEBOOK_CONFIG_ID'),
        'version' => env('META_FACEBOOK_GRAPH_VERSION'),
        'redirect_uri' => env('META_FACEBOOK_REDIRECT_URI'),
    ],
    'instagram' => $direct ? [
        'enabled' => true,
        'direct' => true,
        'unified_id' => env('INSTAGRAM_UNIFIED_CONFIG_ID'),
        'version' => env('INSTAGRAM_GRAPH_VERSION', 'v27.0'),
        'app_id' => env('INSTAGRAM_APP_ID'),
        'secret' => env('INSTAGRAM_APP_SECRET'),
        'redirect_uri' => env('INSTAGRAM_REDIRECT_URI'),
    ] : [
        'direct' => false,
        'enabled' => env('META_INSTAGRAM_ENABLED', false),
        'app_id' => env('META_APP_ID'),
        'secret' => env('META_APP_SECRET'),
        'config_id' => env('META_CONFIG_ID', env('META_INSTAGRAM_CONFIG_ID')),
        'version' => env('META_GRAPH_API_VERSION', env('META_GRAPH_VERSION')),
    ],
    'threads' => [
        'enabled' => env('THREADS_ENABLED', false),
        'redirect_uri' => env('THREADS_REDIRECT_URI'),
        'app_id' => env('THREADS_APP_ID', env('ID_aplikasi_Threads')),
        'app_name' => env('THREADS_APP_NAME', env('Nama_tampilan_Threads')),
        'secret' => env('THREADS_APP_SECRET', env('Threads_APP_SECRET')),
    ],
    'public_base' => env('SOCIAL_OAUTH_PUBLIC_BASE_URL'),
    'hosts' => array_filter(array_map('trim', explode(',', (string) env('SOCIAL_OAUTH_ALLOWED_CALLBACK_HOSTS', '')))),
    'paths' => [
        'instagram' => '/oauth/instagram/callback',
        'facebook_page' => '/oauth/facebook/callback',
        'threads' => '/oauth/threads/callback',
        'tiktok' => '/oauth/tiktok/callback',
    ],
];
