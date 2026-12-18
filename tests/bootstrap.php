<?php

require __DIR__.'/../vendor/autoload.php';

$_ENV['APP_KEY'] = $_SERVER['APP_KEY'] = 'base64:'.base64_encode(random_bytes(32));
