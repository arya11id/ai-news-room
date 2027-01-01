<?php

namespace App\Domain\News;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

final class FeedFetcher
{
    public function __construct(private FeedPreview $parser) {}

    public function normalize(string $url): string
    {
        if (strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $url)
            || ! preg_match('~^https?://[a-z0-9.-]+(?::[0-9]+)?(?:[/?]|$)~i', $url)
            || str_contains($url, '#')) {
            throw new RuntimeException('unsafe_url');
        }
        $uri = new Uri($url);
        $host = $uri->getHost();
        if ($uri->getPort() !== null || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || ! preg_match('/\.[a-z]{2,63}$/D', $host)
            || preg_match('/\.(localhost|local|internal|home|arpa|onion|invalid|test)$/D', $host)
            || preg_match('/(?:token|secret|signature|password|auth|api[_-]?key|credential|access_key|[?&]key)=/i', '?'.urldecode($uri->getQuery()))) {
            throw new RuntimeException('unsafe_url');
        }

        return (string) $uri->withPath($uri->getPath() ?: '/');
    }

    public function publicAddress(array $addresses): string
    {
        if (! $addresses) {
            throw new RuntimeException('dns_failed');
        }
        foreach ($addresses as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)
                || preg_match('/^(?:0\.|224\.|(?:22[5-9]|23\d)\.|168\.63\.129\.16$|192\.88\.99\.)/', $ip)) {
                throw new RuntimeException('unsafe_url');
            }
        }
        return $addresses[0];
    }

    public function redirect(string $base, string $location): string
    {
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $location) || strlen($location) > 2048) {
            throw new RuntimeException('unsafe_url');
        }
        $next = $this->normalize((string) UriResolver::resolve(new Uri($base), new Uri($location)));
        if (str_starts_with($base, 'https:') && ! str_starts_with($next, 'https:')) {
            throw new RuntimeException('unsafe_url');
        }
        return $next;
    }

    public function test(string $input): array
    {
        return $this->fetch($input);
    }

    public function poll(object $source): array
    {
        return $this->fetch($source->feed_url, $source);
    }

    private function fetch(string $input, ?object $source = null): array
    {
        $start = hrtime(true);
        $status = null;
        $result = ['health' => 'fetch_failed', 'preview' => [], 'warnings' => []];
        try {
            $url = $this->normalize($input);
            $hosts = [];
            for ($hop = 0; ; $hop++) {
                $host = parse_url($url, PHP_URL_HOST);
                if (! isset($hosts[$host]) && ! RateLimiter::attempt('rss:'.hash('sha256', $host), 10, fn () => true, 60)) {
                    throw new RuntimeException('rate_limited');
                }
                $hosts[$host] = true;
                $ip = $this->publicAddress(@gethostbynamel($host.'.') ?: []);
                $remaining = 10000 - (int) ((hrtime(true) - $start) / 1e6);
                if ($remaining <= 0) {
                    throw new RuntimeException('timeout');
                }
                [$status, $location, $body, $headers] = $this->request($url, $host, $ip, $remaining, $hop === 0 ? $source : null);
                if ($status === 304 && $hop === 0 && ($source?->etag || $source?->last_modified_header)) {
                    $result['health'] = 'unchanged';
                    break;
                }
                if ($status === 200) {
                    $result = $this->parser->parse($body, $source !== null);
                    if ($source && $hop === 0) {
                        $result += $headers;
                    }
                    break;
                }
                if (! in_array($status, [301, 302, 303, 307, 308], true) || ! $location || $hop >= 3) {
                    throw new RuntimeException('http_error');
                }
                $url = $this->redirect($url, $location);
            }
        } catch (\Throwable $e) {
            $result['warnings'] = [in_array($e->getMessage(), [
                'unsafe_url','dns_failed','rate_limited','timeout','http_error','feed_too_large',
            ], true) ? $e->getMessage() : 'fetch_failed'];
        }

        return $result + ['http_status' => $status, 'latency_ms' => (int) ((hrtime(true) - $start) / 1e6)];
    }

    public function publicDocument(string $url, int $timeout): string
    {
        $url = $this->normalize($url);
        $host = parse_url($url, PHP_URL_HOST);
        if (!str_starts_with($url,'https://') || $timeout < 1 ||
            !RateLimiter::attempt('evidence:'.hash('sha256',$host), 8, fn()=>true, 60)) {
            throw new RuntimeException('unsafe_or_limited');
        }
        $ip = $this->publicAddress(@gethostbynamel($host.'.') ?: []);
        [$status, , $body] = $this->request($url,$host,$ip,min($timeout,4000),null,true);
        if ($status!==200) throw new RuntimeException('http_error');
        return $body;
    }

    public function image(string $url): string
    {
        $url = $this->normalize($url);
        $host = parse_url($url, PHP_URL_HOST);
        if (!str_starts_with($url,'https://') || !in_array($host,['akcdn.detik.net.id','ichef.bbci.co.uk'],true)) {
            throw new RuntimeException('unsafe_url');
        }
        $ip = $this->publicAddress(@gethostbynamel($host.'.') ?: []);
        [$status, , $body] = $this->request($url,$host,$ip,6000,null,image:true);
        if ($status!==200) throw new RuntimeException('http_error');
        return $body;
    }

    private function request(string $url, string $host, string $ip, int $timeout, ?object $source, bool $document=false, bool $image=false): array
    {
        $port = str_starts_with($url, 'https:') ? 443 : 80;
        $body = '';
        $location = null;
        $large = false;
        $headers = [];
        $requestHeaders = $document ? ['Accept: application/xml, text/xml, text/html'] : ['Accept: application/rss+xml, application/atom+xml, application/xml, text/xml'];
        foreach (['If-None-Match' => $source?->etag, 'If-Modified-Since' => $source?->last_modified_header] as $key => $value) {
            if ($value && preg_match('/^[ -~]{1,190}$/D', $value)) {
                $requestHeaders[] = $key.': '.$value;
            }
        }
        $client = curl_init($url);
        if ($image) $requestHeaders = ['Accept: image/jpeg, image/png, image/webp'];
        curl_setopt_array($client, [
            CURLOPT_PROXY => '', CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_RESOLVE => ["$host:$port:$ip"], CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_TIMEOUT_MS => $timeout, CURLOPT_CONNECTTIMEOUT_MS => min(3000, $timeout),
            CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'AI-Newsroom/6.2 FeedPreview',
            CURLOPT_HTTPHEADER => $requestHeaders,
            CURLOPT_HEADERFUNCTION => static function ($ch, $line) use (&$location, &$headers) {
                if (preg_match('/^(etag|last-modified): *([ -~]{1,190})$/iD', trim($line), $match)) {
                    $headers[strtolower($match[1]) === 'etag' ? 'etag' : 'last_modified_header'] = $match[2];
                }
                if (stripos($line, 'Location:') === 0) {
                    $location = trim(substr($line, 9));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($ch, $chunk) use (&$body, &$large) {
                if (strlen($body) + strlen($chunk) > 2097152) {
                    $large = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        if (curl_exec($client) === false || curl_getinfo($client, CURLINFO_PRIMARY_IP) !== $ip) {
            throw new RuntimeException($large ? 'feed_too_large' : (curl_errno($client) === CURLE_OPERATION_TIMEDOUT ? 'timeout' : 'fetch_failed'));
        }

        return [curl_getinfo($client, CURLINFO_RESPONSE_CODE), $location, $body, $headers];
    }
}
