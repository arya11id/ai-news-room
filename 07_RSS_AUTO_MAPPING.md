# RSS/Atom Auto-Detection, Mapping & Article Enrichment

**Product decision:** user cukup tempel URL + Test Fetch + preview + save. **Manual mapping bukan prasyarat**. Advanced Mapping hanya untuk feed nonstandar, custom field atau parser diagnostics.

## Input form

Fields: `name`, `url`, `type=rss_atom|google_trends`, `language`, optional country, `enabled`; plus frequency/priority optional. Test button fetch sample **without persisting as active source**. Saving source after successful test stores `detected_mapping` (JSONB) and parser fingerprint. Manual override is source-scoped and versioned.

## Parsing precedence

| Normalized property | RSS / Atom fallback order | Required? |
|---|---|---|
| `title` | `item.title`, `entry.title` | yes for usable candidate |
| `canonical_url` | `item.link`, `entry.link[@rel=alternate].@href`, valid URL from guid only if explicitly permalink | yes |
| `source_guid` | `guid`, `entry.id`, fallback canonical URL hash | strongly preferred |
| `summary` | `description`, `summary`, safe plain text excerpt of content | optional |
| `content_text` | `content:encoded`, `atom:content`, later article extraction | optional |
| `published_at` | `pubDate`, `published`, `updated`, other unambiguous date metadata | optional, never fabricate |
| `author` | `author`, `dc:creator` | optional |
| `categories` | `category`, `dc:subject` | optional |
| `image_candidates` | `media:content`, `media:thumbnail`, image enclosure, safe HTML preview | optional |

Date must normalize UTC and keep source timestamp. If missing, `freshness_status=unknown` and don't silently infer publish time from fetch time. Avoid treating Atom `updated` as original publish time without provenance flag.

## Handling messy inputs

- RSS 2.0/Atom with namespace, CDATA, different encodings, escaped HTML and multiple media tags.
- Reject/diagnose invalid XML; optionally recover with a **safe tolerant parser** if configured, but label `partial` and log parse warning. Never invent data.
- Strip HTML scripts/events in previews, bound max document size and fetch duration.
- Validate redirects at every hop, enforce scheme HTTP(S) only, public DNS/IP allowlist rules and block private/link-local/metadata IP (SSRF).
- Cache ETag/Last-Modified; respect per-domain rate limits and policy restrictions. Individual source failing must not block other feeds.
- Canonical URL resolution, tracking parameter removal conservatively, GUID fallback, content fingerprints; semantic cluster only after exact dedup.
- If feed summary incomplete, optionally fetch article page through allowed ArticleExtractor (JSON-LD/article semantic HTML), label extraction confidence and source; never bypass paywalls/access rules.
- Image URLs are evidence candidates, not proof of publishing rights. Media Library should track licensing/attribution/permissions before reuse.

## Source health states

`healthy`, `partial`, `mapping_error`, `fetch_failed`, `disabled`. Display `last_checked`, item count, 7-day pass count, error diagnostic and edit mapping. Source can be healthy even if items have no cover image; those fields remain null.

## Manual mapping UX

- Advanced panel shows detected path → target field, sample values, required/optional fields and validation warnings.
- Allow choosing namespace/XPath-like structured selector from predefined safe parser paths, no arbitrary remote executable expressions.
- Re-test mapping with preview before activate; custom mapping does not silently replace a working previous version. Mapping changes are versioned and audited.

## Agent responsibilities

News Intelligence chooses when/how to call `rss.fetch_sources`, trends and web tools and what to research. **The tool** downloads/parses RSS; Hermes never needs raw XML for normal runs. Laravel queues and persists normalized candidates. If Hermes is offline, source polling fallback stores raw candidate metadata and marks `awaiting_analysis`.

## Acceptance test matrix

| Case | Expected |
|---|---|
| Valid RSS2 with image and dates | 3–5 preview items mapped correctly |
| Atom with alternate link | canonical_url populated correctly |
| Missing image | usable candidate with `image=null` |
| Missing publication date | `freshness=unknown`, no invented date |
| `content:encoded` or CDATA | clean content safely extracted |
| Malformed XML source | diagnosed, source `partial/failed`, other sources unaffected |
| 304 Not Modified | no unnecessary new candidate |
| Duplicate URLs / GUID across polls | no repeated candidate |
| Source URL private IP / redirect to localhost | SSRF blocked before content fetch |
| Feed returns HTML not RSS | user-facing validation error, no fake mapping |
| Custom mapping | persisted version + retest preview |
| Article page extraction unavailable | remains partial, routes for evidence/manual review |
