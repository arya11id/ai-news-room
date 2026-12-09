# Database Design & ERD — PostgreSQL

**Status:** conceptual logical model; Laravel migration file belum dibuat. Foreign keys, constraints, unique indexes wajib saat implementasi.

```mermaid
erDiagram
 USERS ||--o{ TEAM_MEMBERS : has
 SOCIAL_ACCOUNTS ||--o{ PUBLISH_TARGETS : receives
 NEWS_SOURCES ||--o{ SOURCE_FETCH_LOGS : runs
 NEWS_SOURCES ||--o{ NEWS_CANDIDATES : originates
 DISCOVERY_RUNS ||--o{ NEWS_CANDIDATES : collects
 NEWS_CANDIDATES }o--|| TOPIC_CLUSTERS : groups
 TOPIC_CLUSTERS ||--o{ CONTENT_PROJECTS : produces
 CONTENT_PROJECTS ||--o{ CONTENT_REVISIONS : versions
 CONTENT_REVISIONS ||--o{ CONTENT_SLIDES : has
 CONTENT_REVISIONS ||--o{ RENDER_ASSETS : outputs
 CONTENT_REVISIONS ||--o{ EDITORIAL_APPROVALS : approved
 CONTENT_PROJECTS ||--o{ PUBLISH_TARGETS : distributes
 PUBLISH_TARGETS ||--o{ PUBLISH_ATTEMPTS : logs
 SOCIAL_ACCOUNTS ||--o{ SOCIAL_METRIC_SNAPSHOTS : measures
 PUBLISH_TARGETS ||--o{ POST_METRIC_SNAPSHOTS : measures
 AGENT_RUNS ||--o{ AGENT_TOOL_CALLS : traces
 BRAIN_RELEASES ||--o{ AGENT_RUNS : resolves
```

## Per tabel dan unique invariant

| Domain | Tabel | Kolom kunci dan constraint |
|---|---|---|
| team | users, roles, permissions, role_has_permissions, team_members | email unique, active flag, revoked_at |
| social | social_accounts, oauth_credentials | platform, external_user_id unique per platform, encrypted token, granted_scopes, expires_at |
| sources | news_sources | id, type, name, url, lang, enabled, health, `mapping_mode(auto/custom)`, detected_mapping JSONB, custom_mapping JSONB, sample_preview JSONB, etag, last_modified, last_checked_at |
| sources | source_fetch_logs | source_id, run_id, http_status, parse_type, mapped_count, rejected_count, error_class/error_message, latency_ms, checked_at |
| discovery | discovery_runs, news_candidates, topic_clusters, candidate_evidence | batch status; canonical_url hash unique; external GUID source scoped; text fingerprint; cluster link; evidence URL/extracted_at |
| AI | agent_definitions, agent_runs, agent_tool_calls | five role codes, active, Brain release, model gateway, input/output JSONB, schema_version, latency, tokens, cost, error |
| decisions | decision_runs, decision_feedback, decision_policy_versions | Laya route/abstain/prediction_set, version, reviewer outcome |
| Brain | brain_documents, brain_revisions, brain_releases, brain_release_items | only published release activated; immutable revision and run snapshot |
| content | content_projects, content_revisions, content_slides | revision sequential unique per content; slide_index 1–5 unique per revision; slide type enum |
| media | media_assets, media_licenses, render_assets, render_jobs | sha256, owner/source, crop/focal, allowed usage, revision checksum, renderer version |
| editorial | fact_claims, claim_evidence, quality_gate_runs, editorial_approvals | claim statuses, gate result, approval by revision, reviewer, timestamp |
| publishing | publish_targets, publish_attempts, published_posts | per social account status, scheduled_at UTC, revision, external id, idempotency key unique, status uncertainty |
| analytics | social_metric_snapshots, post_metric_snapshots, analytics_sync_runs, learning_recommendations, experiments | metric key + sample time unique, nullable unavailable status, audit decision |
| operations | workflow_runs, workflow_events, health_checks, cost_records, audit_logs | correlation IDs, actor, sanitized event, timestamps |

## Kunci penting PostgreSQL

```sql
-- Contoh referensi desain, bukan migration siap produksi.
CREATE UNIQUE INDEX ux_source_url ON news_sources ((lower(url)));
CREATE UNIQUE INDEX ux_candidate_canonical_hash ON news_candidates (canonical_url_hash);
CREATE UNIQUE INDEX ux_content_slide_order ON content_slides (content_revision_id, slide_index);
CREATE UNIQUE INDEX ux_publish_idempotency ON publish_targets (idempotency_key);
CREATE INDEX idx_fetch_source_at ON source_fetch_logs (news_source_id, checked_at DESC);
CREATE INDEX idx_agent_runs_role_at ON agent_runs (agent_role, started_at DESC);
```

Index nama kolom disesuaikan migration final. Jangan menerapkan SQL mentah ini pada skema yang belum dibentuk.

## Normalized candidate example

```json
{
 "source_id":"src_01", "title":"Contoh judul", "canonical_url":"https://example.org/article",
 "summary":"Ringkasan bersih", "content_text":null, "published_at":null,
 "image_candidates":[{"url":"https://example.org/photo.jpg","origin":"media:content"}],
 "author":null,"categories":[],"source_guid":"guid-001", "mapping_version":1,
 "freshness_status":"unknown", "extract_status":"rss_partial"
}
```

## Retention/security

Raw XML/HTML cache with limited TTL, do not store full scraped pages forever by default. Asset storage private and deduplicate by content hash. OAuth tokens encrypted at rest; secrets absent from JSONB logs. Analytics null/unavailable representation separate from zero. Backup and restore documented, dry-run before production. All timestamps UTC plus timezone at UI.
