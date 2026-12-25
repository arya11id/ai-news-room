<?php

if (getenv('REVIEWER_MODE') !== 'Https') {
    throw new RuntimeException('Public verification requires HTTPS reviewer mode.');
}

$base = 'https://review.guardianofnight.my.id';
$handle = curl_init();
curl_setopt_array($handle, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_COOKIEFILE => '',
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_URL => $base.'/login',
]);

$response = curl_exec($handle);
if ($response === false || curl_getinfo($handle, CURLINFO_RESPONSE_CODE) !== 200) {
    throw new RuntimeException('Public reviewer login page unavailable.');
}
$headers = substr($response, 0, curl_getinfo($handle, CURLINFO_HEADER_SIZE));
if (! preg_match('/^Set-Cookie: ai_newsroom_review_session=[^\r\n]*;\s*secure(?:;|\r?$)/mi', $headers)
    || ! preg_match('/^Set-Cookie: XSRF-TOKEN=([^;]+)/mi', $headers, $match)) {
    throw new RuntimeException('Public reviewer cookies invalid.');
}
$csrf = urldecode($match[1]);

curl_setopt_array($handle, [
    CURLOPT_URL => $base.'/login',
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['X-XSRF-TOKEN: '.$csrf],
    CURLOPT_POSTFIELDS => http_build_query([
        'email' => 'reviewer@ai-newsroom.test',
        'password' => getenv('REVIEWER_BOOTSTRAP_PASSWORD'),
    ]),
]);
$response = curl_exec($handle);
$headers = $response === false ? '' : substr($response, 0, curl_getinfo($handle, CURLINFO_HEADER_SIZE));
if ($response === false || curl_getinfo($handle, CURLINFO_RESPONSE_CODE) !== 302
    || ! preg_match('~^Location: https://review\.guardianofnight\.my\.id/?\r?$~mi', $headers)) {
    throw new RuntimeException('Public reviewer login failed.');
}

curl_setopt_array($handle, [
    CURLOPT_POST => false,
    CURLOPT_HTTPGET => true,
    CURLOPT_HTTPHEADER => [],
]);
foreach (['/social' => 200, '/team' => 403, '/integrations' => 403] as $path => $expected) {
    curl_setopt($handle, CURLOPT_URL, $base.$path);
    $response = curl_exec($handle);
    $actual = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    if ($response === false || $actual !== $expected) {
        throw new RuntimeException('Public reviewer route '.$path.' returned '.$actual.', expected '.$expected.'.');
    }
}

echo "Public reviewer HTTPS login and role boundaries passed.\n";
