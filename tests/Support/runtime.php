<?php

header('Content-Type: application/json');
echo json_encode([
    'php' => PHP_VERSION, 'sapi' => PHP_SAPI,
    'extensions' => array_values(array_intersect(get_loaded_extensions(), [
        'pdo_pgsql', 'pgsql', 'redis', 'openssl', 'mbstring', 'fileinfo', 'intl',
    ])),
]);
