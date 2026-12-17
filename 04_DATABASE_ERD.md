> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

> **Update v5:** tabel OAuth dan token menjadi kebutuhan database pertama setelah users/RBAC. `social_accounts` dan grant harus dibuat sebelum `publish_targets`. Rincian pada `19_SOCIAL_CONNECTOR_ARCHITECTURE.md`.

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
| AI | agent_definitions, agent_runs, agent_tool_calls | eight role codes, active, Brain release, model gateway, input/output JSONB, schema_version, latency, tokens, cost, error |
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

## Social OAuth migrations — P1/P2, wajib

| Table | Primary/unique/reference | Isi krusial |
|---|---|---|
| `social_provider_apps` | `id`, unique `(platform, app_alias)` | alias app dan konfigurasi non-rahasia; secret di environment |
| `social_oauth_sessions` | uuid, unique hashed state | actor, provider, PKCE encrypted if any, TTL, consumed_at, return_to |
| `social_auth_grants` | `id`, FK provider app+user | provider user grant, encrypted user/refresh token, scopes, expiry, metadata |
| `social_accounts` | `id`, unique `(provider_app_id, platform, platform_account_id)` | each IG/Threads/TikTok account or FB Page, token encrypted, permission/capability flags |
| `social_connection_events` | `id`, FK account nullable | audits of connect/reconnect/revoke/errors without secrets |
| `social_provider_capability_checks` | `id`, FK account | check status (`allowed/denied/unknown`), timestamps, evidence metadata |

**Constraint:** `username` can change; never use as unique key. Soft delete must not allow accidental duplicate account when reconnecting. Token ciphertext stored `TEXT`. Never persist raw `code`, `state`, access token, refresh token in event logs. State should be stored hashed and consumed atomically. Consider DB lock for refresh rotation. No migrations have been executed in this package.

```mermaid
erDiagram
 USERS ||--o{ SOCIAL_OAUTH_SESSIONS : starts
 USERS ||--o{ SOCIAL_AUTH_GRANTS : owns
 SOCIAL_PROVIDER_APPS ||--o{ SOCIAL_AUTH_GRANTS : grants
 SOCIAL_PROVIDER_APPS ||--o{ SOCIAL_ACCOUNTS : registers
 SOCIAL_AUTH_GRANTS ||--o{ SOCIAL_ACCOUNTS : backs
 SOCIAL_ACCOUNTS ||--o{ SOCIAL_CONNECTION_EVENTS : audits
 SOCIAL_ACCOUNTS ||--o{ SOCIAL_PROVIDER_CAPABILITY_CHECKS : validates
 SOCIAL_ACCOUNTS ||--o{ PUBLISH_TARGETS : targets
```


## v6 operational persistence

PostgreSQL retains authoritative transactional state, including `agent_runs`, `workflow_runs`, `publish_targets`, `publish_attempts`, `media_assets` with relative local-disk path/checksum. Redis holds queue/cache/locks rather than permanent business records; `queue:work redis` handles Windows development workers; Horizon optional only on supported Linux. Avoid database jobs table as primary queue. Lock token refresh and publishing idempotently; do not depend on Redis state for audit.

## Contract v6.1 yang mengikat
Dokumen ini sebelumnya masih conceptual. **Spesifikasi per tabel (fungsi, kolom, tipe, nullable, FK, unique, index, urutan migrasi) ada pada `24_DATABASE_MIGRATION_BLUEPRINT.md`.** Kode referensi Laravel migrations berada di `reference_migrations/`; tabel sudah dipecah per phase agar Codex tidak harus menebak struktur. Laravel default users/cache/sessions/password_reset maupun package RBAC harus direkonsiliasi untuk menghindari duplicate table sebelum menerapkan referensi ini. Data produksi tidak boleh otomatis dihapus. Redis tidak menyimpan data domain permanen.


## Data update v6.2

Tetap **56 tabel** sesuai blueprint; `agent_definitions` 8 row melalui seeder (bukan 5), `skill_manifest` menyimpan asal/version/pinned commit, `agent_runs.input_payload.stage` membedakan `fact-editorial` preflight/final QA. Satu `workflow_runs.correlation_id` mengikat seluruh handoff. Tidak diperlukan perubahan struktur migrasi untuk menambah tiga role; lihat `31_AGENT_CONTRACTS_AND_TESTS.md`.

