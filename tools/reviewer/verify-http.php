<?php

$base = 'http://127.0.0.1:18949';
$httpsMode = getenv('REVIEWER_MODE') === 'Https';
$requestHeaders = $httpsMode ? ['Host: review.guardianofnight.my.id', 'X-Forwarded-Proto: https'] : [];
$handle = curl_init();
curl_setopt_array($handle, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_COOKIEFILE => '',
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_TIMEOUT => 8,
    CURLOPT_URL => $base.'/login',
    CURLOPT_HTTPHEADER => $requestHeaders,
]);
$response = curl_exec($handle);
if ($response === false || curl_getinfo($handle, CURLINFO_RESPONSE_CODE) !== 200) {
    throw new RuntimeException('Reviewer HTTP login page failed.');
}
$headers = substr($response, 0, curl_getinfo($handle, CURLINFO_HEADER_SIZE));
if ($httpsMode) {
    if (! preg_match('/^Set-Cookie: ai_newsroom_review_session=[^\r\n]*;\s*secure(?:;|\r?$)/mi', $headers)) {
        throw new RuntimeException('Reviewer HTTPS session cookie is not Secure.');
    }
    if (! str_contains($response, 'https://review.guardianofnight.my.id/build/')) {
        throw new RuntimeException('Reviewer HTTPS asset URL missing.');
    }
    echo "Reviewer HTTPS origin headers passed.\n";
    exit;
}
if (! preg_match('/^Set-Cookie: XSRF-TOKEN=([^;]+)/mi', $headers, $match)) {
    throw new RuntimeException('Reviewer HTTP CSRF cookie missing.');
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
$code = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
if ($response === false || $code !== 302 || ! preg_match('/^Location: http:\/\/127\.0\.0\.1:18949\/?\r?$/mi', substr($response, 0, curl_getinfo($handle, CURLINFO_HEADER_SIZE)))) {
    throw new RuntimeException('Reviewer HTTP login POST failed, status '.$code.'.');
}
curl_setopt_array($handle, [
    CURLOPT_URL => $base.'/',
    CURLOPT_POST => false,
    CURLOPT_HTTPGET => true,
    CURLOPT_HTTPHEADER => [],
]);
$response = curl_exec($handle);
$code = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
if ($response === false || $code !== 200) {
    throw new RuntimeException('Reviewer authenticated page failed, status '.$code.'.');
}
echo "Reviewer HTTP login passed.\n";
