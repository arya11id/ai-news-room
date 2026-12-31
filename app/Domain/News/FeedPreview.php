<?php

namespace App\Domain\News;

use DateTimeImmutable;
use DateTimeZone;
use DOMDocument;
use DOMElement;
use DOMXPath;

final class FeedPreview
{
    public function parse(string $xml, bool $poll = false): array
    {
        $error = static fn ($code) => ['health' => 'mapping_error', 'warnings' => [$code], 'preview' => []];
        if (strlen($xml) > 2097152) {
            return $error('feed_too_large');
        }
        if (trim($xml) === '' || str_contains($xml, "\0") || stripos($xml, '<!DOCTYPE') !== false) {
            return $error('invalid_xml');
        }
        $doc = new DOMDocument();
        if (! @$doc->loadXML($xml, LIBXML_NONET | LIBXML_NO_XXE | LIBXML_NOERROR | LIBXML_NOWARNING) || $doc->doctype) {
            return $error('invalid_xml');
        }
        $root = $doc->documentElement;
        $atom = $root->localName === 'feed' && $root->namespaceURI === 'http://www.w3.org/2005/Atom';
        if (! $atom && ($root->nodeName !== 'rss' || $root->getAttribute('version') !== '2.0')) {
            return $error('unsupported_feed');
        }
        $x = new DOMXPath($doc, false);
        foreach ([
            'a' => 'http://www.w3.org/2005/Atom',
            'dc' => 'http://purl.org/dc/elements/1.1/',
            'media' => 'http://search.yahoo.com/mrss/',
            'content' => 'http://purl.org/rss/1.0/modules/content/',
        ] as $prefix => $uri) {
            $x->registerNamespace($prefix, $uri);
        }
        $nodes = $x->query($atom ? '/a:feed/a:entry' : '/rss/channel/item');
        $preview = $mapping = $warnings = $urls = $guids = [];
        foreach ($nodes as $index => $node) {
            if ($index >= 500) {
                $warnings[] = 'item_limit';
                break;
            }
            [$item, $paths] = $this->item($x, $node, $atom);
            if ($item['title'] === null || ! $item['url']) {
                $warnings[] = 'missing_title_or_valid_link';
                continue;
            }
            if (isset($urls[$item['url']]) || isset($guids[$item['source_guid']])) {
                $warnings[] = 'duplicate';
                continue;
            }
            $urls[$item['url']] = $guids[$item['source_guid']] = true;
            $mapping += $paths;
            if ($poll || count($preview) < 5) {
                $preview[] = $item;
            }
        }
        if (! $nodes->length) {
            $warnings[] = 'empty_feed';
        }

        return [
            'feed_format' => $atom ? 'atom' : 'rss2',
            'health' => ! $preview ? 'mapping_error' : ($warnings ? 'partial' : 'healthy'),
            'items_seen' => $nodes->length, 'detected_mapping' => $mapping,
            'preview' => $preview, 'warnings' => array_values(array_unique($warnings)),
        ];
    }

    private function item(DOMXPath $x, DOMElement $node, bool $atom): array
    {
        $paths = [];
        $read = function (string $key, array $queries, bool $link = false) use ($x, $node, $atom, &$paths) {
            foreach ($queries as $query) {
                foreach ($x->query($query, $node) as $field) {
                    $value = $link ? $this->url(trim($field->textContent)) : $this->plain($field->textContent);
                    if ($value !== null && $value !== '') {
                        $paths[$key] = ($atom ? 'entry.' : 'item.').str_replace('/@', '.@', preg_replace('~(^|/)a:|\[.*?\]~', '$1', $query));
                        return $value;
                    }
                }
            }
            return null;
        };
        $title = $read('title', [$atom ? 'a:title' : 'title']);
        $url = $read('url', $atom ? ['a:link[@rel="alternate" or not(@rel)]/@href']
            : ['link', 'guid[@isPermaLink="true"]'], true);
        $guid = $read('source_guid', [$atom ? 'a:id' : 'guid']);
        $content = $read('content_text', [$atom ? 'a:content' : 'content:encoded']);
        $summary = $read('summary', [$atom ? 'a:summary' : 'description']);
        if (! $summary && $content) {
            $paths['summary'] = $paths['content_text'];
            $summary = mb_substr($content, 0, 320);
        }
        $image = $read('image_url', ['media:content[(not(@type) or starts-with(@type,"image/")) and (not(@medium) or @medium="image")]/@url',
            'media:thumbnail/@url', $atom ? 'a:link[@rel="enclosure" and starts-with(@type,"image/")]/@href'
                : 'enclosure[starts-with(@type,"image/")]/@url'], true);
        $source = $read('published_at', $atom ? ['a:published', 'a:updated'] : ['pubDate', 'dc:date']);
        $published = $source ? $this->utc($source) : null;
        $warnings = $published ? [] : [$source ? 'publication_date_invalid' : 'publication_date_missing'];
        if (($paths['published_at'] ?? '') === 'entry.updated') {
            $warnings[] = 'date_from_updated';
        }
        $categories = [];
        foreach ($x->query($atom ? 'a:category/@term' : 'category | dc:subject', $node) as $category) {
            $categories[] = $this->plain($category->textContent);
        }

        return [[
            'title' => $title, 'url' => $url, 'source_guid' => $guid ?? hash('sha256', (string) $url),
            'summary' => $summary, 'content_text' => $content, 'image_url' => $image,
            'author' => $read('author', $atom ? ['a:author/a:name'] : ['author', 'dc:creator']),
            'categories' => array_values(array_unique($categories)),
            'source_timestamp' => $source, 'published_at' => $published,
            'freshness_status' => $published ? 'known' : 'unknown', 'warnings' => $warnings,
        ], $paths];
    }

    private function plain(string $text): string
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('~<(script|style)\b[^>]*>.*?</\1\s*>~is', '', $text) ?? '';
        return mb_substr(trim(strip_tags($text)), 0, 4096);
    }

    // Display only. A network client must separately validate DNS and pin every connection.
    private function url(string $url): ?string
    {
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! preg_match('~^https?://~i', $url)
            || parse_url($url, PHP_URL_USER) !== null) {
            return null;
        }
        $host = strtolower(trim(parse_url($url, PHP_URL_HOST), '[].'));
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                return null;
            }
        } elseif (! str_contains($host, '.') || preg_match('/(\.local|\.localhost|\.internal|\.[0-9]+)$/', $host)) {
            return null;
        }
        [$base, $query] = array_pad(explode('?', explode('#', $url)[0], 2), 2, '');
        $parts = array_filter(explode('&', $query), fn ($p) => $p !== '' && ! preg_match('/^(utm_[^=]+|fbclid|gclid)=/i', $p));
        return $base.($parts ? '?'.implode('&', $parts) : '');
    }

    private function utc(string $source): ?string
    {
        foreach ([DATE_RFC3339_EXTENDED, DATE_RFC3339, 'D, d M Y H:i:s O', 'D, d M Y H:i:s T'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $source);
            if ($date && ! DateTimeImmutable::getLastErrors()) {
                return $date->setTimezone(new DateTimeZone('UTC'))->format(DATE_ATOM);
            }
        }
        return null;
    }
}
