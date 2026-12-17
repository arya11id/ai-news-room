> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# PostgreSQL — Database Contract & Laravel Migration Blueprint v6.1

## 1. Peran dokumen
Dokumen ini menggantikan desain conceptual v6: **daftar tabel lengkap (fase, fitur, fungsi, kolom beserta tipe/nullable, unique/index, foreign keys)** dan **dua belas file Laravel migration referensi** ada pada folder `reference_migrations/` (6 fase dan 6 FK pass, satu per fase). Mereka merupakan kode awal yang dapat diadaptasi Codex, **belum dieksekusi** pada server pengguna.

**PENTING:** Laravel starter bisa membuat `users`, `cache`, `sessions`, `password_reset_tokens`, `failed_jobs`; Spatie bisa membuat `roles`,`permissions`,`model_has_roles`,`role_has_permissions`. *Jangan install migrasi duplikat*. Jika memakai Spatie Permission, **gunakan migration vendor** dan adaptasikan `user_roles` ke `model_has_roles` bawaan, bukan membuat dua sistem RBAC. Import blueprint hanya ke **database test kosong** yang spesifik. Lakukan `php artisan migrate:status`, `schema:dump`/backup, dan review sebelum menerapkan pada DB development nyata. **Jangan jalankan migrate:fresh pada database pengguna.**

## 2. Konvensi kolom dan relasi
- PK setiap tabel: `id BIGINT` auto increment; `created_at`/`updated_at` timestamp; tabel dengan soft deletes memiliki `deleted_at`.
- `!` setelah tipe berarti `NOT NULL`; tanpa `!` nullable. `string` = varchar(191), `text`, `longtext`, `json` = PostgreSQL JSONB, `decimal` = decimal(18,4), `timestamp` dan `bigint` sesuai Laravel Schema builder.
- `required:boolean` default false (override via business layer); `JSONB NOT NULL` wajib diisi dari seeder/controller. Tanggal disimpan UTC. Nilai `null` untuk metrik tidak tersedia, tidak sama dengan 0.
- Kolom `*_encrypted` menggunakan Laravel `encrypted` cast (ciphertext) dan TEXT, bukan unique index; `state_hash` SHA-256 unique, state code asli tidak disimpan/log.
- `onDelete`: FK required RESTRICT, nullable SET NULL; review setiap pivot/event retention sebelum production. Hapus akun via soft delete/status agar audit publishing tetap tersedia.
- Status disimpan sebagai string dan divalidasi oleh PHP enums/validation. CHECK constraints PostgreSQL tambahan bisa ditambahkan setelah status lifecycle distabilkan.

## 3. Urutan migrasi (G1–G6)

| File | Fase | Fokus |
|---|---|---|
| `2026_12_17_000001_create_p1_tables.php` + `000002_add_p1_foreign_keys.php` | P1/G1 | Core + RBAC + workflow + FK P1 |
| `000003_create_p2_tables.php` + `000004_add_p2_foreign_keys.php` | P2/G2 | Multi-account OAuth + FK P2 |
| `000005_create_p3_tables.php` + `000006_add_p3_foreign_keys.php` | P3/G3 | RSS/discovery + FK P3 |
| `000007_create_p4_tables.php` + `000008_add_p4_foreign_keys.php` | P4/G4 | Brain, 8 agent, Laya, content, render, QA + FK P4 |
| `000009_create_p5_tables.php` + `000010_add_p5_foreign_keys.php` | P5/G5 | Publishing + FK P5 |
| `000011_create_p6_tables.php` + `000012_add_p6_foreign_keys.php` | P6/G6 | Analytics/learning/health + FK P6 |

**FK diselesaikan per gate**, sehingga P2 social accounts sudah memiliki foreign keys meskipun tabel RSS/AI belum dibuat. Jadwal timestamp migrasi bernomor 000001–000012 memastikan urutan `create → fk` pada setiap fase.

## 4. Seluruh tabel dan fungsinya

| Tabel | Fase | Fitur | Fungsi dan invariants |
|---|---|---|---|
| `users` | P1 | F04 | Identitas pengguna internal & login dashboard; unique: email |
| `roles` | P1 | F04 | Role RBAC internal Admin, Social Media, KOL, Viewer; unique: name/guard_name |
| `permissions` | P1 | F04 | Hak granular untuk OAuth, review, publish, brain, config; unique: name/guard_name |
| `role_has_permissions` | P1 | F04 | Pivot many-to-many role dan permission; unique: role_id/permission_id |
| `user_roles` | P1 | F04 | Pivot pengguna ke role; unique: user_id/role_id |
| `team_invites` | P1 | F04 | Undangan anggota tim dengan hash token sekali pakai; unique: token_hash |
| `app_settings` | P1 | F02/F03 | Key/value pengaturan mode kerja AI dan brand aktif; unique: key |
| `brand_profiles` | P1 | F03 | Identitas brand, handle, warna dan template default; unique: name |
| `audit_logs` | P1 | F04/F18 | Log audit actor/action/data yang telah disanitasi; unique: — |
| `social_provider_apps` | P2 | F01 | Konfigurasi provider app Meta/TikTok, alias, mode izin; SECRET di env; unique: platform/app_alias |
| `social_oauth_sessions` | P2 | F01 | State OAuth hashed, PKCE secret terenkripsi, ttl & once consume; unique: public_id, state_hash |
| `social_auth_grants` | P2 | F01 | Otorisasi provider user; encrypted user/refresh tokens dan expiry; unique: provider_app_id/provider_user_id/user_id |
| `social_accounts` | P2 | F01/F07 | Masing-masing akun IG/Threads/TikTok atau Facebook Page independen; unique: provider_app_id/platform/platform_account_id |
| `social_connection_events` | P2 | F01/F18 | Audit koneksi/reconnect/token error tanpa token mentah; unique: — |
| `social_capability_checks` | P2 | F01/F10 | Bukti permission publish/insights per akun & media type; unique: social_account_id/capability |
| `news_sources` | P3 | F05 | RSS/Atom/Trends sources, mapping auto/custom dan health; unique: feed_url_hash |
| `discovery_runs` | P3 | F08/F11 | Satu batch pencarian berita dengan statistik & status; unique: — |
| `source_fetch_logs` | P3 | F05/F18 | Fetch log per source/run termasuk parser, HTTP, kesalahan; unique: — |
| `topic_clusters` | P3 | F11 | Gabungan semantik berita duplikat / isu sama; unique: fingerprint |
| `news_candidates` | P3 | F05/F11 | Artikel ter-normalisasi hasil RSS/Trends/riset; unique: canonical_url_hash |
| `candidate_evidence` | P3 | F11/F14 | Referensi sumber primer dan waktu akses bukti; unique: — |
| `agent_definitions` | P4 | F15 | Delapan role Hermes registry dan model/skill policy; unique: code |
| `brain_documents` | P4 | F06 | Nama, path dan ownership AI Brain Markdown; unique: path |
| `brain_revisions` | P4 | F06 | History teks Markdown immutable & author; unique: brain_document_id/revision_no |
| `brain_releases` | P4 | F06 | Versi publikasi kumpulan Brain yang aktif; unique: release_code |
| `brain_release_items` | P4 | F06 | Pemetaan release ke exact revision Brain; unique: brain_release_id/brain_revision_id |
| `agent_runs` | P4 | F08/F15 | Pelacakan invokasi role, model, hasil JSON, biaya, timeout; unique: — |
| `agent_tool_calls` | P4 | F08/F15 | Per tool invocation audit; tidak boleh mengandung secret; unique: — |
| `decision_policy_versions` | P4 | F11/F15 | Versi kebijakan Laya dan kalibrasi; unique: version_code |
| `decision_runs` | P4 | F11 | Laya triage, route auto/review, abstain dan evidence; unique: — |
| `decision_feedback` | P4 | F17 | Feedback review terhadap keputusan Laya; unique: — |
| `media_assets` | P4 | F13 | Asli/upload/thumbnail, local path dan hak cipta; unique: sha256 |
| `media_licenses` | P4 | F13 | Bukti lisensi/atribusi media; unique: — |
| `templates` | P4 | F12 | Koleksi template dan profil rendering; unique: name |
| `template_revisions` | P4 | F12 | Layout JSON immutable untuk master/variants; unique: template_id/revision_no/profile |
| `content_projects` | P4 | F07 | Satu proyek konten dan status editorial utama; unique: — |
| `content_revisions` | P4 | F07 | Snapshot konten immutable untuk editor/review/publish; unique: content_project_id/revision_no |
| `content_slides` | P4 | F07 | Lima slide JSON terurut dan tipe cover/body/closing; unique: content_revision_id/slide_index |
| `render_jobs` | P4 | F07/F12 | Job render metadata, versi renderer, progres/status; unique: — |
| `render_assets` | P4 | F07/F12 | JPG master/variant dan checksum/dimensi; unique: content_revision_id/slide_index/profile/sha256 |
| `fact_claims` | P4 | F07/F14 | Daftar klaim yang wajib diverifikasi per revisi; unique: — |
| `claim_evidence` | P4 | F14 | Tautan bukti klaim, bukti pendukung/kontradiksi; unique: — |
| `quality_gate_runs` | P4 | F14 | Hasil gate per revisi beserta alasan dan policy; unique: — |
| `editorial_approvals` | P4 | F07/F14 | Persetujuan manusia terkunci ke revisi dan render checksum; unique: — |
| `publish_targets` | P5 | F07/F09 | Satu tujuan posting per account dan revisi; unique: idempotency_key |
| `publish_attempts` | P5 | F09/F18 | Setiap permintaan API dan hasil uncertain/succeeded; unique: publish_target_id/attempt_no |
| `published_posts` | P5 | F09 | Post sukses pada provider, URL dan platform ID; unique: publish_target_id |
| `analytics_sync_runs` | P6 | F10 | Riwayat sinkronisasi analytics per akun; unique: — |
| `social_metric_snapshots` | P6 | F10 | Metrik akun per hari, metric availability dan value nullable; unique: social_account_id/metric_key/observed_at |
| `post_metric_snapshots` | P6 | F10 | Metrik spesifik posting per waktu & provider; unique: published_post_id/metric_key/observed_at |
| `learning_recommendations` | P6 | F17 | Usulan perubahan scoring/brain, perlu persetujuan manusia; unique: — |
| `experiments` | P6 | F17 | Eksperimen konten dan hipotesis terukur; unique: — |
| `workflow_runs` | P1 | F08/F18 | Correlated workflow state untuk discovery–publish; unique: correlation_id |
| `workflow_events` | P1 | F08/F18 | Event workflow granular untuk activity log; unique: — |
| `health_checks` | P6 | F18 | Status service Laravel, Redis, DB, Hermes, renderer; unique: — |
| `cost_records` | P6 | F18 | Biaya token/model yang terukur per agent/step; unique: — |

## 5. Detail field seluruh tabel

Di bawah ini `NULL` berarti opsional, `NOT NULL` wajib; `id` PK auto dan timestamps implicit.

### `users` — F04 (P1)
**Fungsi:** Identitas pengguna internal & login dashboard.

| Kolom | Tipe | Nullability |
|---|---|---|
| `name` | `string` | NOT NULL |
| `email` | `string` | NOT NULL |
| `password` | `string` | NOT NULL |
| `is_active` | `boolean` | NOT NULL |
| `last_login_at` | `timestamp` | NULL |

**Unique:** (`email`).

### `roles` — F04 (P1)
**Fungsi:** Role RBAC internal Admin, Social Media, KOL, Viewer.

| Kolom | Tipe | Nullability |
|---|---|---|
| `name` | `string` | NOT NULL |
| `guard_name` | `string` | NOT NULL |

**Unique:** (`name`, `guard_name`).

### `permissions` — F04 (P1)
**Fungsi:** Hak granular untuk OAuth, review, publish, brain, config.

| Kolom | Tipe | Nullability |
|---|---|---|
| `name` | `string` | NOT NULL |
| `guard_name` | `string` | NOT NULL |

**Unique:** (`name`, `guard_name`).

### `role_has_permissions` — F04 (P1)
**Fungsi:** Pivot many-to-many role dan permission.

| Kolom | Tipe | Nullability |
|---|---|---|
| `role_id` | `bigint` | NOT NULL |
| `permission_id` | `bigint` | NOT NULL |

**FK:** `role_id` → `roles.id`, `permission_id` → `permissions.id`.

**Unique:** (`role_id`, `permission_id`).

### `user_roles` — F04 (P1)
**Fungsi:** Pivot pengguna ke role.

| Kolom | Tipe | Nullability |
|---|---|---|
| `user_id` | `bigint` | NOT NULL |
| `role_id` | `bigint` | NOT NULL |

**FK:** `user_id` → `users.id`, `role_id` → `roles.id`.

**Unique:** (`user_id`, `role_id`).

### `team_invites` — F04 (P1)
**Fungsi:** Undangan anggota tim dengan hash token sekali pakai.

| Kolom | Tipe | Nullability |
|---|---|---|
| `email` | `string` | NOT NULL |
| `role_id` | `bigint` | NOT NULL |
| `invited_by` | `bigint` | NOT NULL |
| `token_hash` | `string` | NOT NULL |
| `expires_at` | `timestamp` | NOT NULL |
| `accepted_at` | `timestamp` | NULL |

**FK:** `role_id` → `roles.id`, `invited_by` → `users.id`.

**Unique:** (`token_hash`).

**Index:** (`email`, `expires_at`).

### `app_settings` — F02/F03 (P1)
**Fungsi:** Key/value pengaturan mode kerja AI dan brand aktif.

| Kolom | Tipe | Nullability |
|---|---|---|
| `key` | `string` | NOT NULL |
| `value` | `json` | NOT NULL |
| `updated_by` | `bigint` | NULL |

**FK:** `updated_by` → `users.id`.

**Unique:** (`key`).

### `brand_profiles` — F03 (P1)
**Fungsi:** Identitas brand, handle, warna dan template default.

| Kolom | Tipe | Nullability |
|---|---|---|
| `name` | `string` | NOT NULL |
| `handle` | `string` | NULL |
| `primary_color` | `string` | NULL |
| `accent_color` | `string` | NULL |
| `settings` | `json` | NOT NULL |
| `is_active` | `boolean` | NOT NULL |

**Unique:** (`name`).

### `audit_logs` — F04/F18 (P1)
**Fungsi:** Log audit actor/action/data yang telah disanitasi.

| Kolom | Tipe | Nullability |
|---|---|---|
| `actor_id` | `bigint` | NULL |
| `action` | `string` | NOT NULL |
| `subject_type` | `string` | NULL |
| `subject_id` | `bigint` | NULL |
| `payload` | `json` | NOT NULL |
| `correlation_id` | `uuid` | NULL |
| `ip_address` | `string` | NULL |

**FK:** `actor_id` → `users.id`.

**Index:** (`action`, `created_at`), (`correlation_id`).

### `social_provider_apps` — F01 (P2)
**Fungsi:** Konfigurasi provider app Meta/TikTok, alias, mode izin; SECRET di env.

| Kolom | Tipe | Nullability |
|---|---|---|
| `platform` | `string` | NOT NULL |
| `app_alias` | `string` | NOT NULL |
| `config` | `json` | NOT NULL |
| `review_status` | `string` | NOT NULL |

**Unique:** (`platform`, `app_alias`).

### `social_oauth_sessions` — F01 (P2)
**Fungsi:** State OAuth hashed, PKCE secret terenkripsi, ttl & once consume.

| Kolom | Tipe | Nullability |
|---|---|---|
| `public_id` | `uuid` | NOT NULL |
| `user_id` | `bigint` | NOT NULL |
| `provider_app_id` | `bigint` | NOT NULL |
| `state_hash` | `string` | NOT NULL |
| `pkce_verifier_encrypted` | `text` | NULL |
| `return_to` | `string` | NOT NULL |
| `expires_at` | `timestamp` | NOT NULL |
| `consumed_at` | `timestamp` | NULL |

**FK:** `user_id` → `users.id`, `provider_app_id` → `social_provider_apps.id`.

**Unique:** (`public_id`), (`state_hash`).

**Index:** (`user_id`, `expires_at`).

### `social_auth_grants` — F01 (P2)
**Fungsi:** Otorisasi provider user; encrypted user/refresh tokens dan expiry.

| Kolom | Tipe | Nullability |
|---|---|---|
| `user_id` | `bigint` | NOT NULL |
| `provider_app_id` | `bigint` | NOT NULL |
| `provider_user_id` | `string` | NOT NULL |
| `access_token_encrypted` | `text` | NULL |
| `refresh_token_encrypted` | `text` | NULL |
| `scopes` | `json` | NOT NULL |
| `expires_at` | `timestamp` | NULL |
| `grant_expires_at` | `timestamp` | NULL |
| `status` | `string` | NOT NULL |

**FK:** `user_id` → `users.id`, `provider_app_id` → `social_provider_apps.id`.

**Unique:** (`provider_app_id`, `provider_user_id`, `user_id`).

**Index:** (`status`, `expires_at`).

### `social_accounts` — F01/F07 (P2)
**Fungsi:** Masing-masing akun IG/Threads/TikTok atau Facebook Page independen.

| Kolom | Tipe | Nullability |
|---|---|---|
| `provider_app_id` | `bigint` | NOT NULL |
| `grant_id` | `bigint` | NULL |
| `platform` | `string` | NOT NULL |
| `platform_account_id` | `string` | NOT NULL |
| `username` | `string` | NULL |
| `display_name` | `string` | NULL |
| `access_token_encrypted` | `text` | NULL |
| `refresh_token_encrypted` | `text` | NULL |
| `scopes` | `json` | NOT NULL |
| `connection_status` | `string` | NOT NULL |
| `token_expires_at` | `timestamp` | NULL |
| `capabilities` | `json` | NOT NULL |
| `verified_at` | `timestamp` | NULL |
| `disconnected_at` | `timestamp` | NULL |

**FK:** `provider_app_id` → `social_provider_apps.id`, `grant_id` → `social_auth_grants.id`.

**Unique:** (`provider_app_id`, `platform`, `platform_account_id`).

**Index:** (`platform`, `connection_status`), (`token_expires_at`).

### `social_connection_events` — F01/F18 (P2)
**Fungsi:** Audit koneksi/reconnect/token error tanpa token mentah.

| Kolom | Tipe | Nullability |
|---|---|---|
| `social_account_id` | `bigint` | NULL |
| `user_id` | `bigint` | NULL |
| `event_type` | `string` | NOT NULL |
| `error_code` | `string` | NULL |
| `metadata` | `json` | NOT NULL |

**FK:** `social_account_id` → `social_accounts.id`, `user_id` → `users.id`.

**Index:** (`social_account_id`, `created_at`).

### `social_capability_checks` — F01/F10 (P2)
**Fungsi:** Bukti permission publish/insights per akun & media type.

| Kolom | Tipe | Nullability |
|---|---|---|
| `social_account_id` | `bigint` | NOT NULL |
| `capability` | `string` | NOT NULL |
| `status` | `string` | NOT NULL |
| `checked_at` | `timestamp` | NOT NULL |
| `metadata` | `json` | NOT NULL |

**FK:** `social_account_id` → `social_accounts.id`.

**Unique:** (`social_account_id`, `capability`).

**Index:** (`status`, `checked_at`).

### `news_sources` — F05 (P3)
**Fungsi:** RSS/Atom/Trends sources, mapping auto/custom dan health.

| Kolom | Tipe | Nullability |
|---|---|---|
| `name` | `string` | NOT NULL |
| `feed_url` | `text` | NOT NULL |
| `feed_url_hash` | `string` | NOT NULL |
| `source_type` | `string` | NOT NULL |
| `language` | `string` | NOT NULL |
| `mapping_mode` | `string` | NOT NULL |
| `detected_mapping` | `json` | NULL |
| `custom_mapping` | `json` | NULL |
| `is_enabled` | `boolean` | NOT NULL |
| `health_status` | `string` | NOT NULL |
| `etag` | `string` | NULL |
| `last_modified_header` | `string` | NULL |
| `last_checked_at` | `timestamp` | NULL |

**Unique:** (`feed_url_hash`).

**Index:** (`is_enabled`, `source_type`).

### `discovery_runs` — F08/F11 (P3)
**Fungsi:** Satu batch pencarian berita dengan statistik & status.

| Kolom | Tipe | Nullability |
|---|---|---|
| `status` | `string` | NOT NULL |
| `trigger_type` | `string` | NOT NULL |
| `started_at` | `timestamp` | NOT NULL |
| `finished_at` | `timestamp` | NULL |
| `sources_checked` | `integer` | NOT NULL |
| `candidates_found` | `integer` | NOT NULL |
| `correlation_id` | `uuid` | NULL |

**Index:** (`status`, `started_at`).

### `source_fetch_logs` — F05/F18 (P3)
**Fungsi:** Fetch log per source/run termasuk parser, HTTP, kesalahan.

| Kolom | Tipe | Nullability |
|---|---|---|
| `news_source_id` | `bigint` | NOT NULL |
| `discovery_run_id` | `bigint` | NULL |
| `http_status` | `integer` | NULL |
| `fetched_count` | `integer` | NOT NULL |
| `accepted_count` | `integer` | NOT NULL |
| `error_code` | `string` | NULL |
| `error_message` | `text` | NULL |
| `latency_ms` | `integer` | NULL |
| `checked_at` | `timestamp` | NOT NULL |

**FK:** `news_source_id` → `news_sources.id`, `discovery_run_id` → `discovery_runs.id`.

**Index:** (`news_source_id`, `checked_at`).

### `topic_clusters` — F11 (P3)
**Fungsi:** Gabungan semantik berita duplikat / isu sama.

| Kolom | Tipe | Nullability |
|---|---|---|
| `canonical_title` | `text` | NOT NULL |
| `category` | `string` | NULL |
| `summary` | `text` | NULL |
| `fingerprint` | `string` | NOT NULL |
| `status` | `string` | NOT NULL |

**Unique:** (`fingerprint`).

**Index:** (`category`, `status`).

### `news_candidates` — F05/F11 (P3)
**Fungsi:** Artikel ter-normalisasi hasil RSS/Trends/riset.

| Kolom | Tipe | Nullability |
|---|---|---|
| `news_source_id` | `bigint` | NULL |
| `discovery_run_id` | `bigint` | NULL |
| `topic_cluster_id` | `bigint` | NULL |
| `source_guid` | `string` | NOT NULL |
| `title` | `text` | NOT NULL |
| `canonical_url` | `text` | NOT NULL |
| `canonical_url_hash` | `string` | NOT NULL |
| `summary` | `text` | NULL |
| `content_text` | `text` | NULL |
| `published_at` | `timestamp` | NULL |
| `freshness_status` | `string` | NOT NULL |
| `extraction_status` | `string` | NOT NULL |
| `mapping_version` | `integer` | NOT NULL |
| `image_candidates` | `json` | NOT NULL |

**FK:** `news_source_id` → `news_sources.id`, `discovery_run_id` → `discovery_runs.id`, `topic_cluster_id` → `topic_clusters.id`.

**Unique:** (`canonical_url_hash`).

**Index:** (`topic_cluster_id`, `published_at`), (`news_source_id`, `published_at`).

### `candidate_evidence` — F11/F14 (P3)
**Fungsi:** Referensi sumber primer dan waktu akses bukti.

| Kolom | Tipe | Nullability |
|---|---|---|
| `news_candidate_id` | `bigint` | NOT NULL |
| `url` | `text` | NOT NULL |
| `source_name` | `string` | NULL |
| `excerpt` | `text` | NULL |
| `accessed_at` | `timestamp` | NOT NULL |
| `evidence_hash` | `string` | NULL |

**FK:** `news_candidate_id` → `news_candidates.id`.

**Index:** (`news_candidate_id`, `accessed_at`).

### `agent_definitions` — F15 (P4)
**Fungsi:** Delapan role Hermes registry dan model/skill policy.

| Kolom | Tipe | Nullability |
|---|---|---|
| `code` | `string` | NOT NULL |
| `name` | `string` | NOT NULL |
| `is_active` | `boolean` | NOT NULL |
| `config` | `json` | NOT NULL |
| `skill_manifest` | `json` | NOT NULL |

**Unique:** (`code`).

### `brain_documents` — F06 (P4)
**Fungsi:** Nama, path dan ownership AI Brain Markdown.

| Kolom | Tipe | Nullability |
|---|---|---|
| `path` | `string` | NOT NULL |
| `agent_code` | `string` | NULL |
| `visibility` | `string` | NOT NULL |

**Unique:** (`path`).

### `brain_revisions` — F06 (P4)
**Fungsi:** History teks Markdown immutable & author.

| Kolom | Tipe | Nullability |
|---|---|---|
| `brain_document_id` | `bigint` | NOT NULL |
| `revision_no` | `integer` | NOT NULL |
| `content` | `longtext` | NOT NULL |
| `content_sha256` | `string` | NOT NULL |
| `created_by` | `bigint` | NOT NULL |

**FK:** `brain_document_id` → `brain_documents.id`, `created_by` → `users.id`.

**Unique:** (`brain_document_id`, `revision_no`).

**Index:** (`brain_document_id`).

### `brain_releases` — F06 (P4)
**Fungsi:** Versi publikasi kumpulan Brain yang aktif.

| Kolom | Tipe | Nullability |
|---|---|---|
| `release_code` | `string` | NOT NULL |
| `status` | `string` | NOT NULL |
| `activated_at` | `timestamp` | NULL |
| `activated_by` | `bigint` | NULL |

**FK:** `activated_by` → `users.id`.

**Unique:** (`release_code`).

**Index:** (`status`, `activated_at`).

### `brain_release_items` — F06 (P4)
**Fungsi:** Pemetaan release ke exact revision Brain.

| Kolom | Tipe | Nullability |
|---|---|---|
| `brain_release_id` | `bigint` | NOT NULL |
| `brain_revision_id` | `bigint` | NOT NULL |

**FK:** `brain_release_id` → `brain_releases.id`, `brain_revision_id` → `brain_revisions.id`.

**Unique:** (`brain_release_id`, `brain_revision_id`).

### `agent_runs` — F08/F15 (P4)
**Fungsi:** Pelacakan invokasi role, model, hasil JSON, biaya, timeout.

| Kolom | Tipe | Nullability |
|---|---|---|
| `agent_definition_id` | `bigint` | NOT NULL |
| `brain_release_id` | `bigint` | NULL |
| `news_candidate_id` | `bigint` | NULL |
| `content_project_id` | `bigint` | NULL |
| `status` | `string` | NOT NULL |
| `input_payload` | `json` | NOT NULL |
| `output_payload` | `json` | NULL |
| `model_id` | `string` | NULL |
| `schema_version` | `string` | NOT NULL |
| `started_at` | `timestamp` | NOT NULL |
| `finished_at` | `timestamp` | NULL |
| `input_tokens` | `integer` | NULL |
| `output_tokens` | `integer` | NULL |
| `cost_usd` | `decimal` | NULL |
| `latency_ms` | `integer` | NULL |
| `error_code` | `string` | NULL |
| `correlation_id` | `uuid` | NOT NULL |

**FK:** `agent_definition_id` → `agent_definitions.id`, `brain_release_id` → `brain_releases.id`, `news_candidate_id` → `news_candidates.id`.

**Index:** (`agent_definition_id`, `started_at`), (`status`, `started_at`), (`correlation_id`).

### `agent_tool_calls` — F08/F15 (P4)
**Fungsi:** Per tool invocation audit; tidak boleh mengandung secret.

| Kolom | Tipe | Nullability |
|---|---|---|
| `agent_run_id` | `bigint` | NOT NULL |
| `tool_name` | `string` | NOT NULL |
| `status` | `string` | NOT NULL |
| `request_summary` | `json` | NOT NULL |
| `response_summary` | `json` | NULL |
| `duration_ms` | `integer` | NULL |

**FK:** `agent_run_id` → `agent_runs.id`.

**Index:** (`agent_run_id`, `created_at`).

### `decision_policy_versions` — F11/F15 (P4)
**Fungsi:** Versi kebijakan Laya dan kalibrasi.

| Kolom | Tipe | Nullability |
|---|---|---|
| `version_code` | `string` | NOT NULL |
| `config` | `json` | NOT NULL |
| `is_active` | `boolean` | NOT NULL |

**Unique:** (`version_code`).

### `decision_runs` — F11 (P4)
**Fungsi:** Laya triage, route auto/review, abstain dan evidence.

| Kolom | Tipe | Nullability |
|---|---|---|
| `news_candidate_id` | `bigint` | NOT NULL |
| `decision_policy_version_id` | `bigint` | NOT NULL |
| `route` | `string` | NOT NULL |
| `abstain` | `boolean` | NOT NULL |
| `prediction_set` | `json` | NOT NULL |
| `score` | `decimal` | NOT NULL |
| `reasoning` | `text` | NULL |
| `run_payload` | `json` | NOT NULL |

**FK:** `news_candidate_id` → `news_candidates.id`, `decision_policy_version_id` → `decision_policy_versions.id`.

**Index:** (`news_candidate_id`, `created_at`).

### `decision_feedback` — F17 (P4)
**Fungsi:** Feedback review terhadap keputusan Laya.

| Kolom | Tipe | Nullability |
|---|---|---|
| `decision_run_id` | `bigint` | NOT NULL |
| `reviewer_id` | `bigint` | NOT NULL |
| `outcome` | `string` | NOT NULL |
| `notes` | `text` | NULL |

**FK:** `decision_run_id` → `decision_runs.id`, `reviewer_id` → `users.id`.

**Index:** (`decision_run_id`, `created_at`).

### `media_assets` — F13 (P4)
**Fungsi:** Asli/upload/thumbnail, local path dan hak cipta.

| Kolom | Tipe | Nullability |
|---|---|---|
| `owner_id` | `bigint` | NULL |
| `source_url` | `text` | NULL |
| `storage_disk` | `string` | NOT NULL |
| `storage_path` | `text` | NOT NULL |
| `mime_type` | `string` | NOT NULL |
| `width` | `integer` | NULL |
| `height` | `integer` | NULL |
| `size_bytes` | `bigint` | NOT NULL |
| `sha256` | `string` | NOT NULL |
| `provenance` | `json` | NOT NULL |
| `rights_status` | `string` | NOT NULL |

**FK:** `owner_id` → `users.id`.

**Unique:** (`sha256`).

**Index:** (`rights_status`).

### `media_licenses` — F13 (P4)
**Fungsi:** Bukti lisensi/atribusi media.

| Kolom | Tipe | Nullability |
|---|---|---|
| `media_asset_id` | `bigint` | NOT NULL |
| `license_type` | `string` | NOT NULL |
| `attribution` | `text` | NULL |
| `proof_url` | `text` | NULL |
| `permitted_uses` | `json` | NOT NULL |

**FK:** `media_asset_id` → `media_assets.id`.

**Index:** (`media_asset_id`).

### `templates` — F12 (P4)
**Fungsi:** Koleksi template dan profil rendering.

| Kolom | Tipe | Nullability |
|---|---|---|
| `name` | `string` | NOT NULL |
| `orientation` | `string` | NOT NULL |
| `is_active` | `boolean` | NOT NULL |

**Unique:** (`name`).

### `template_revisions` — F12 (P4)
**Fungsi:** Layout JSON immutable untuk master/variants.

| Kolom | Tipe | Nullability |
|---|---|---|
| `template_id` | `bigint` | NOT NULL |
| `revision_no` | `integer` | NOT NULL |
| `layout` | `json` | NOT NULL |
| `profile` | `string` | NOT NULL |
| `sha256` | `string` | NOT NULL |

**FK:** `template_id` → `templates.id`.

**Unique:** (`template_id`, `revision_no`, `profile`).

### `content_projects` — F07 (P4)
**Fungsi:** Satu proyek konten dan status editorial utama.

| Kolom | Tipe | Nullability |
|---|---|---|
| `topic_cluster_id` | `bigint` | NULL |
| `creator_id` | `bigint` | NULL |
| `title` | `text` | NOT NULL |
| `editorial_status` | `string` | NOT NULL |
| `current_revision_id` | `bigint` | NULL |

**FK:** `topic_cluster_id` → `topic_clusters.id`, `creator_id` → `users.id`.

**Index:** (`editorial_status`, `created_at`).

### `content_revisions` — F07 (P4)
**Fungsi:** Snapshot konten immutable untuk editor/review/publish.

| Kolom | Tipe | Nullability |
|---|---|---|
| `content_project_id` | `bigint` | NOT NULL |
| `revision_no` | `integer` | NOT NULL |
| `caption` | `longtext` | NULL |
| `hashtags` | `json` | NOT NULL |
| `brand_snapshot` | `json` | NOT NULL |
| `template_revision_id` | `bigint` | NOT NULL |
| `authored_by` | `bigint` | NULL |
| `render_status` | `string` | NOT NULL |

**FK:** `content_project_id` → `content_projects.id`, `template_revision_id` → `template_revisions.id`, `authored_by` → `users.id`.

**Unique:** (`content_project_id`, `revision_no`).

**Index:** (`content_project_id`, `created_at`).

### `content_slides` — F07 (P4)
**Fungsi:** Lima slide JSON terurut dan tipe cover/body/closing.

| Kolom | Tipe | Nullability |
|---|---|---|
| `content_revision_id` | `bigint` | NOT NULL |
| `slide_index` | `integer` | NOT NULL |
| `slide_type` | `string` | NOT NULL |
| `title` | `text` | NULL |
| `body` | `longtext` | NULL |
| `kicker` | `string` | NOT NULL |
| `image_asset_id` | `bigint` | NULL |
| `layout_overrides` | `json` | NOT NULL |

**FK:** `content_revision_id` → `content_revisions.id`, `image_asset_id` → `media_assets.id`.

**Unique:** (`content_revision_id`, `slide_index`).

**Index:** (`content_revision_id`).

### `render_jobs` — F07/F12 (P4)
**Fungsi:** Job render metadata, versi renderer, progres/status.

| Kolom | Tipe | Nullability |
|---|---|---|
| `content_revision_id` | `bigint` | NOT NULL |
| `template_revision_id` | `bigint` | NOT NULL |
| `status` | `string` | NOT NULL |
| `renderer_version` | `string` | NOT NULL |
| `started_at` | `timestamp` | NULL |
| `completed_at` | `timestamp` | NULL |
| `error_code` | `string` | NULL |

**FK:** `content_revision_id` → `content_revisions.id`, `template_revision_id` → `template_revisions.id`.

**Index:** (`status`, `created_at`).

### `render_assets` — F07/F12 (P4)
**Fungsi:** JPG master/variant dan checksum/dimensi.

| Kolom | Tipe | Nullability |
|---|---|---|
| `content_revision_id` | `bigint` | NOT NULL |
| `render_job_id` | `bigint` | NOT NULL |
| `slide_index` | `integer` | NOT NULL |
| `profile` | `string` | NOT NULL |
| `storage_path` | `text` | NOT NULL |
| `width` | `integer` | NOT NULL |
| `height` | `integer` | NOT NULL |
| `mime_type` | `string` | NOT NULL |
| `sha256` | `string` | NOT NULL |
| `size_bytes` | `bigint` | NOT NULL |

**FK:** `content_revision_id` → `content_revisions.id`, `render_job_id` → `render_jobs.id`.

**Unique:** (`content_revision_id`, `slide_index`, `profile`, `sha256`).

**Index:** (`content_revision_id`, `profile`).

### `fact_claims` — F07/F14 (P4)
**Fungsi:** Daftar klaim yang wajib diverifikasi per revisi.

| Kolom | Tipe | Nullability |
|---|---|---|
| `content_revision_id` | `bigint` | NOT NULL |
| `claim_text` | `text` | NOT NULL |
| `risk_level` | `string` | NOT NULL |
| `verification_status` | `string` | NOT NULL |
| `reviewer_id` | `bigint` | NULL |

**FK:** `content_revision_id` → `content_revisions.id`, `reviewer_id` → `users.id`.

**Index:** (`content_revision_id`, `risk_level`).

### `claim_evidence` — F14 (P4)
**Fungsi:** Tautan bukti klaim, bukti pendukung/kontradiksi.

| Kolom | Tipe | Nullability |
|---|---|---|
| `fact_claim_id` | `bigint` | NOT NULL |
| `evidence_url` | `text` | NOT NULL |
| `evidence_text` | `text` | NULL |
| `evidence_type` | `string` | NOT NULL |
| `verified_at` | `timestamp` | NULL |

**FK:** `fact_claim_id` → `fact_claims.id`.

**Index:** (`fact_claim_id`).

### `quality_gate_runs` — F14 (P4)
**Fungsi:** Hasil gate per revisi beserta alasan dan policy.

| Kolom | Tipe | Nullability |
|---|---|---|
| `content_revision_id` | `bigint` | NOT NULL |
| `gate_version` | `string` | NOT NULL |
| `result` | `string` | NOT NULL |
| `risk_flags` | `json` | NOT NULL |
| `checked_at` | `timestamp` | NOT NULL |

**FK:** `content_revision_id` → `content_revisions.id`.

**Index:** (`content_revision_id`, `checked_at`).

### `editorial_approvals` — F07/F14 (P4)
**Fungsi:** Persetujuan manusia terkunci ke revisi dan render checksum.

| Kolom | Tipe | Nullability |
|---|---|---|
| `content_revision_id` | `bigint` | NOT NULL |
| `approved_by` | `bigint` | NOT NULL |
| `approved_at` | `timestamp` | NOT NULL |
| `approval_status` | `string` | NOT NULL |
| `approved_asset_set_hash` | `string` | NOT NULL |

**FK:** `content_revision_id` → `content_revisions.id`, `approved_by` → `users.id`.

**Index:** (`content_revision_id`, `approved_at`).

### `publish_targets` — F07/F09 (P5)
**Fungsi:** Satu tujuan posting per account dan revisi.

| Kolom | Tipe | Nullability |
|---|---|---|
| `content_project_id` | `bigint` | NOT NULL |
| `content_revision_id` | `bigint` | NOT NULL |
| `social_account_id` | `bigint` | NOT NULL |
| `target_profile` | `string` | NOT NULL |
| `status` | `string` | NOT NULL |
| `scheduled_at` | `timestamp` | NULL |
| `published_at` | `timestamp` | NULL |
| `idempotency_key` | `string` | NOT NULL |
| `external_post_id` | `string` | NULL |

**FK:** `content_project_id` → `content_projects.id`, `content_revision_id` → `content_revisions.id`, `social_account_id` → `social_accounts.id`.

**Unique:** (`idempotency_key`).

**Index:** (`social_account_id`, `status`), (`scheduled_at`, `status`).

### `publish_attempts` — F09/F18 (P5)
**Fungsi:** Setiap permintaan API dan hasil uncertain/succeeded.

| Kolom | Tipe | Nullability |
|---|---|---|
| `publish_target_id` | `bigint` | NOT NULL |
| `attempt_no` | `integer` | NOT NULL |
| `status` | `string` | NOT NULL |
| `response_code` | `integer` | NULL |
| `remote_request_id` | `string` | NULL |
| `error_code` | `string` | NULL |
| `response_metadata` | `json` | NOT NULL |
| `started_at` | `timestamp` | NOT NULL |
| `finished_at` | `timestamp` | NULL |

**FK:** `publish_target_id` → `publish_targets.id`.

**Unique:** (`publish_target_id`, `attempt_no`).

**Index:** (`publish_target_id`, `status`).

### `published_posts` — F09 (P5)
**Fungsi:** Post sukses pada provider, URL dan platform ID.

| Kolom | Tipe | Nullability |
|---|---|---|
| `publish_target_id` | `bigint` | NOT NULL |
| `provider_post_id` | `string` | NOT NULL |
| `post_url` | `text` | NULL |
| `published_at` | `timestamp` | NOT NULL |

**FK:** `publish_target_id` → `publish_targets.id`.

**Unique:** (`publish_target_id`).

### `analytics_sync_runs` — F10 (P6)
**Fungsi:** Riwayat sinkronisasi analytics per akun.

| Kolom | Tipe | Nullability |
|---|---|---|
| `social_account_id` | `bigint` | NOT NULL |
| `status` | `string` | NOT NULL |
| `started_at` | `timestamp` | NOT NULL |
| `finished_at` | `timestamp` | NULL |
| `error_code` | `string` | NULL |

**FK:** `social_account_id` → `social_accounts.id`.

**Index:** (`social_account_id`, `started_at`).

### `social_metric_snapshots` — F10 (P6)
**Fungsi:** Metrik akun per hari, metric availability dan value nullable.

| Kolom | Tipe | Nullability |
|---|---|---|
| `social_account_id` | `bigint` | NOT NULL |
| `metric_key` | `string` | NOT NULL |
| `observed_at` | `timestamp` | NOT NULL |
| `metric_value` | `decimal` | NULL |
| `availability` | `string` | NOT NULL |
| `source_api` | `string` | NOT NULL |

**FK:** `social_account_id` → `social_accounts.id`.

**Unique:** (`social_account_id`, `metric_key`, `observed_at`).

### `post_metric_snapshots` — F10 (P6)
**Fungsi:** Metrik spesifik posting per waktu & provider.

| Kolom | Tipe | Nullability |
|---|---|---|
| `published_post_id` | `bigint` | NOT NULL |
| `metric_key` | `string` | NOT NULL |
| `observed_at` | `timestamp` | NOT NULL |
| `metric_value` | `decimal` | NULL |
| `availability` | `string` | NOT NULL |

**FK:** `published_post_id` → `published_posts.id`.

**Unique:** (`published_post_id`, `metric_key`, `observed_at`).

### `learning_recommendations` — F17 (P6)
**Fungsi:** Usulan perubahan scoring/brain, perlu persetujuan manusia.

| Kolom | Tipe | Nullability |
|---|---|---|
| `generated_by_agent_run_id` | `bigint` | NULL |
| `title` | `text` | NOT NULL |
| `proposed_change` | `json` | NOT NULL |
| `status` | `string` | NOT NULL |
| `reviewed_by` | `bigint` | NULL |

**FK:** `generated_by_agent_run_id` → `agent_runs.id`, `reviewed_by` → `users.id`.

**Index:** (`status`, `created_at`).

### `experiments` — F17 (P6)
**Fungsi:** Eksperimen konten dan hipotesis terukur.

| Kolom | Tipe | Nullability |
|---|---|---|
| `name` | `string` | NOT NULL |
| `hypothesis` | `text` | NOT NULL |
| `variants` | `json` | NOT NULL |
| `status` | `string` | NOT NULL |
| `started_at` | `timestamp` | NULL |
| `ended_at` | `timestamp` | NULL |

**Index:** (`status`, `created_at`).

### `workflow_runs` — F08/F18 (P1)
**Fungsi:** Correlated workflow state untuk discovery–publish.

| Kolom | Tipe | Nullability |
|---|---|---|
| `correlation_id` | `uuid` | NOT NULL |
| `workflow_type` | `string` | NOT NULL |
| `status` | `string` | NOT NULL |
| `started_at` | `timestamp` | NOT NULL |
| `finished_at` | `timestamp` | NULL |

**Unique:** (`correlation_id`).

**Index:** (`status`, `started_at`).

### `workflow_events` — F08/F18 (P1)
**Fungsi:** Event workflow granular untuk activity log.

| Kolom | Tipe | Nullability |
|---|---|---|
| `workflow_run_id` | `bigint` | NOT NULL |
| `event_type` | `string` | NOT NULL |
| `payload` | `json` | NOT NULL |
| `occurred_at` | `timestamp` | NOT NULL |

**FK:** `workflow_run_id` → `workflow_runs.id`.

**Index:** (`workflow_run_id`, `occurred_at`).

### `health_checks` — F18 (P6)
**Fungsi:** Status service Laravel, Redis, DB, Hermes, renderer.

| Kolom | Tipe | Nullability |
|---|---|---|
| `service_name` | `string` | NOT NULL |
| `status` | `string` | NOT NULL |
| `latency_ms` | `integer` | NULL |
| `error_code` | `string` | NULL |
| `checked_at` | `timestamp` | NOT NULL |

**Index:** (`service_name`, `checked_at`).

### `cost_records` — F18 (P6)
**Fungsi:** Biaya token/model yang terukur per agent/step.

| Kolom | Tipe | Nullability |
|---|---|---|
| `agent_run_id` | `bigint` | NULL |
| `currency` | `string` | NOT NULL |
| `amount` | `decimal` | NOT NULL |
| `units` | `json` | NOT NULL |

**FK:** `agent_run_id` → `agent_runs.id`.

**Index:** (`agent_run_id`, `created_at`).


## 6. Business constraints yang harus ditegakkan Codex

- `social_accounts` distinct per provider app/platform/account ID. Reconnect update row tanpa menghapus akun lain; soft delete/revocation harus aman.
- `content_slides.slide_index` hanya 1–5 dengan tepat lima baris per revision sebelum render completed. Tambahkan DB `CHECK (slide_index BETWEEN 1 AND 5)` melalui migration tambahan atau domain validation plus integration test.
- `render_assets.profile` mencakup `master_9x16` dan `instagram_feed_4x5`; master dimensions wajib 1080×1920, IG variant 1080×1350. Server validates actual image bytes, tidak hanya metadata DB.
- `editorial_approvals` pin ke exact content revision + asset set hash; jangan publish revisi lain.
- `publish_targets.idempotency_key` unique; timeout external API memicu remote reconciliation sebelum retry.
- `news_candidates.canonical_url_hash` SHA-256 canonical normalized URL, handle GUID duplicates; `feed_url_hash` unique normalized URL; per-target external post unique policy dapat ditambahkan.
- Seluruh `*_encrypted` memakai encrypted cast; karena ciphertext randomized, jangan query/index berdasarkan token.
- `agent_runs.content_project_id` dan `content_projects.current_revision_id` memiliki FK deferred di migration `000008_add_p4_foreign_keys.php` untuk menghindari circular dependency.
- Status JSON + string perlu `FormRequest` validation / enum, timezone UTC, JSON schema, max lengths, retention, SSRF protection.

## 7. Migration acceptance
1. `php artisan migrate --database=pgsql` pada **database baru kosong khusus pengujian**; Laravel framework migrations/pivot dipilih satu per kebutuhan agar tidak ada dua definitions tabel.
2. `php artisan migrate:status` seluruh migrasi sukses.
3. `migrate:rollback` pada database uji saja, recovery schema berhasil tanpa FK ordering error.
4. Test duplicate email/account/idempotency, foreign key reject, token encryption (plaintext not in SQL dump), invalid OAuth state, concurrent reconnect.
5. Tambahkan seeder delapan role agent, permission defaults, admin pertama dalam script setup terpisah.
6. Reviewed pada PR sebelum diterapkan ke database development nyata, tidak ada destructive changes otomatis.

## Batas verifikasi dokumen
Tidak ada PostgreSQL project pengguna atau Laravel 13 pada mesin pembuat dokumen. Referensi PHP migration telah diperiksa `php -l`, **belum diuji `artisan migrate` pada instance Laravel**. Codex wajib menjalankan migrate/rollback pada database test kosong sebelum merger.


## V6.2 — seeders dan skill lineage

**Tidak ada perubahan tabel/migrasi** untuk 8 role Hermes: upsert seed di `agent_definitions` dengan `code` unique untuk `news-intelligence`, `trend-research`, `fact-editorial`, `instagram-strategist`, `content-creative`, `humanizer-id`, `publishing`, `performance-learning`. Field `skill_manifest` JSONB melacak URI, SHA commit, adapter version, scanner verdict, approval state. Implementasi role count diuji AG8-01. `agent_runs` menyimpan tahap, input/output JSON, audit; `workflow_events` menjadi ledger status. Jangan mengklaim tambahan agent memerlukan 3 daemon atau 3 tabel baru. Rujuk `31_AGENT_CONTRACTS_AND_TESTS.md`.

