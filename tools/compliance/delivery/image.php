<?php
// A separate origin with no Laravel session, credentials or access to draft routes.
header('Cache-Control: private, no-store, max-age=0');
header('Cloudflare-CDN-Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Referrer-Policy: no-referrer');
$name=$_GET['f']??null;
if (!is_string($name) || !preg_match('/^([0-9]{10})-[a-f0-9]{64}\.jpg$/D',$name,$match)
    || (int)$match[1]<=time() || (int)$match[1]>time()+900) {
    http_response_code(404);
    exit;
}
$path=__DIR__.'/../ig-outbox/'.$name;
if (is_link($path) || !is_file($path) || !($bytes=@file_get_contents($path)) ||
    !str_starts_with($bytes,"\xff\xd8\xff")) {
    http_response_code(404);
    exit;
}
header('Content-Type: image/jpeg');
header('Content-Length: '.strlen($bytes));
if ($_SERVER['REQUEST_METHOD']==='GET') echo $bytes;
