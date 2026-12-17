> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# Test Plan & Acceptance Matrix

## Levels

Unit for source parser, dedup, score, auth, state machine; integration for Laravel↔Hermes/Laya/tools/social providers; browser E2E for editor/render; contract tests agent JSON schemas; security SSRF/token/XSS; performance concurrency and disk/CPU. Use fixture feeds locally and mock providers during CI. Production posting requires explicit approval, not part of unattended tests.

## Critical acceptance IDs

| ID | Scenario | Pass condition |
|---|---|---|
| AC01 | Add multiple linked social accounts | linked list per platform, encrypted token, granular connection status |
| AC02 | Manual/Semi/Full + autopilot | correct jobs dispatched, auto_publish OFF default |
| AC03 | Brand edits | snapshots retained on rendered revisions |
| AC04 | Team RBAC | unauthorized mutation 403, audit entries and session revoke |
| AC05A | RSS auto detect | RSS2/Atom fields mapped without user manual mapping |
| AC05B | RSS partial/malformed | diagnostics and partial/failure status, other sources continue |
| AC05C | RSS security | private/local URL and redirects blocked, parser sanitization |
| AC06 | Brain publish/rollback | new runs use release, in-flight run keeps old snapshot |
| AC07A | Agent creates draft | exactly five slide JSON, structured captions and evidence refs |
| AC07B | Auto JPG first render | exactly 5 valid JPG assets ready before needs_review |
| AC07C | Slide edit & re-render | new revision -> stale -> five JPG regenerated |
| AC07D | Fact checklist/source panel | claim status, evidence/score visible; unsupported flagged |
| AC07E | Multi account checkbox | per destination target with separate status, incompatible platform disabled |
| AC08 | Activity logs | 8 agent roles, real job statuses, detailed RSS errors, run_id trace |
| AC09 | Calendar | each account destination independent, UTC/WIB correct |
| AC10 | Analytics | supported metrics correctly surfaced; unsupported is n/a not zero |
| AC11 | Radar | source cluster, scored explanation, manually create draft |
| AC12 | Template Studio | versioned render consistent and editable layers |
| AC13 | Media Library | rights provenance and safe fetching/crop |
| AC14 | Quality Gate | high-risk fails auto-publish despite high viral score |
| AC15 | Agent Control | exactly eight roles and skills, tool ACL, budget, timeouts, disabled Publishing safe |
| AC16 | AI Assistant | diff-based revisions; no silent overwrite of facts |
| AC17 | Learning | measured feedback and proposed-only policy changes |
| AC18 | Health | queue lag/token expiry/render fail/usage metrics and alert |
| AC19 | Hermes integration | can run A1, A2, A3, A4, A5 and validate schema/Brain release |
| AC20 | Laya degradation | unavailable/abstain goes human review; no unsafe publish |
| AC21 | Humanizer | natural Indonesian text but facts preserved |
| AC22 | Publishing idempotency | timeout after remote success does not duplicate post |
| AC23 | Revision guard | cannot publish revision other than approved/rendered revision |
| AC24 | Fallback discovery | Hermes down, feed candidates saved awaiting analysis; no auto post |

## Test fixtures

Create and version fixtures for valid RSS2, Atom, namespaced media, GUID-only case, CDATA content, invalid XML, missing date/image, duplicate item, 304 Not Modified, oversized XML, malicious HTML, localhost redirect, a paywalled article. Include deterministic field expectation and UI preview snapshots.

## Release gates (v6.1 — authoritative; aligns `12_ROADMAP_TRACEABILITY.md`)

- **G0/P0:** Audit Windows/EnvKit + domain HTTPS callback tetap, TLS dan redirect probe provider verified (atau pembatasan eksplisit yang dicatat).
- **G1/P1:** Laravel/auth/RBAC + PostgreSQL/Redis, migrasi lengkap, Windows `queue:work` aktif; **no Horizon** pada Windows native.
- **G2/P2:** Empat konektor OAuth multi-account + encrypted tokens + exact HTTPS callbacks + capability tracking + real tester flow sejauh tersedia, mocks, sign-off jika external review pending. **G2 wajib sebelum P3.**
- **G3/P3:** RSS Auto-Mapping, SSRF safeguards, Radar, source error isolation.
- **G4/P4:** Python compatibility gate Hermes/Laya; 8 roles, Laya, Humanizer, master 5 JPG **1080×1920 9:16**, derivative 4:5 untuk IG feed, Review & QA.
- **G5/P5:** publishing per akun, immutable approval, media HTTPS, idempotency/reconciliation. No unattended public posting.
- **G6/P6+:** analytics, learning, metrics, alerts, backup/restore drill.

Bukti wajib: test command, test DB/schema hash, fixture ID, environment, screenshot/log redacted, reviewer, sign-off. Ketiadaan App Review tidak boleh dipalsukan sebagai kelulusan capability posting.

## OAuth multi-account acceptance (v5, fase P2 sebelum discovery)

| ID | Scenario | Pass conditions |
|---|---|---|
| AC-SOC-01 | OAuth initiated by Admin | Valid provider consent redirect; session bound to actor; no stored password |
| AC-SOC-02 | State replay/mismatch | HTTP error, no token account created, one-time state consumed |
| AC-SOC-03 | Callback denied/cancelled | Clear UI, sanitized logs, no phantom connected account |
| AC-SOC-04 | HTTPS callback and exact URI | Nonmatching redirect rejected; secure session & CSRF state |
| AC-SOC-05 | Multi Instagram | Two distinct professional IG accounts persist independently |
| AC-SOC-06 | Instagram reconnect | Same IG unique account upsert; other IG accounts retained |
| AC-SOC-07 | Multi Threads | Two Threads logins persist, independent credentials |
| AC-SOC-08 | Threads lifecycle | Expiring/revoked grant flagged; reconnect/refresh based on provider rules |
| AC-SOC-09 | Facebook Page picker | One login lists eligible Pages, selection of 2 creates 2 accounts |
| AC-SOC-10 | Facebook least privilege | Page tasks/permissions checked individually; no profile personal publishing |
| AC-SOC-11 | TikTok PKCE | Verifier and code binding validated; bad/missing verifier rejected |
| AC-SOC-12 | Multi TikTok | Two `open_id` accounts persist; refresh token rotation atomic |
| AC-SOC-13 | Token security | Tokens encrypted at rest, absent in API, React props, logs, queues |
| AC-SOC-14 | RBAC | Viewer cannot connect/disconnect; unauthorized attempts 403 |
| AC-SOC-15 | Capability gating | Connected != publishable; missing scope/app review blocks posting target |
| AC-SOC-16 | Disconnect/revoke | Per-account disable/revoke handled without affecting other accounts |
| AC-SOC-17 | Platform API failure | provider-specific failure logged safely, other providers work |
| AC-SOC-18 | TikTok audit restrictions | Unapproved internal-only app cannot be labeled public-post ready; approved/rejected recorded |

All automated tests mock provider calls; integration tests with account tester are controlled and authorized. No live publish performed by unattended CI.


## AC-ENV-v6 — Local environment acceptance

- ENV-01: FrankenPHP serves project via EnvKit; PHP 8.5 confirmed in web request and CLI separately.
- ENV-02: Laravel connects to user-provided EnvKit PostgreSQL; CRUD works with no credential leakage.
- ENV-03: Redis `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`; Windows menjalankan `php artisan queue:work redis` dan memproses fake job, lalu `php artisan queue:failed` dapat dilihat. **Tidak boleh menjalankan `php artisan horizon` native Windows**.
- ENV-04: Redis overlap lock prevents duplicate run.
- ENV-05: `storage/app/private` write/read and signed/policy-controlled download work; file not public by default.
- ENV-06: Disabled external AI and fake OAuth provider allow end-to-end local tests without internet/paid calls.
- ENV-07: All docs and screenshots resolve relative assets inside ZIP.
- ENV-08: local Windows storage is not assumed to be accessible from production; media delivery URL tested separately when needed.

## AC-RENDER v6.1
- RENDER-01: 5 master JPG `1080×1920`, warna RGB/sRGB, rasio 9:16 tepat, checksum per slide.
- RENDER-02: preview identik dengan render untuk revisi/template yang sama; nonempty text/content di safe zone.
- RENDER-03: adapter Instagram Feed menghasilkan derivative yang valid (baseline 1080×1350, 4:5) dengan text reflow, bukan crop membuang makna.
- RENDER-04: TikTok photo carousel memakai master 9:16 bila lolos validator provider.
- RENDER-05: mengganti revision invalidates approval/render, buat 5 asset baru.
- RENDER-06: concurrency awal render=1, timeout dan cleanup temp files.
- RENDER-07: Cyrillic/emoji/Bahasa Indonesia/font fallback aman; lisensi fonts tercatat.
- RENDER-08: file privat tidak dapat diakses via direct public URL tanpa izin.
- RENDER-09: upload JPG asli dan derivative diverifikasi dimensi, format, MIME asli, file-size.
- RENDER-10: download ZIP mengurutkan slide 01–05.
- RENDER-11: hash+renderer version+template version terekam dan audit bisa diperiksa.
- RENDER-12: gambar dari source punya catatan provenance dan rights sebelum publikasi.

## AC-MIG v6.1
- MIG-01: fresh PostgreSQL *test database* `php artisan migrate` menjalankan seluruh migration dalam `reference_migrations` setelah direkonsiliasi dengan Laravel default migrations.
- MIG-02: `migrate:rollback` berhasil pada database uji; tabel existing tidak terhapus pada project sebenarnya.
- MIG-03: FK, unique, delete restriction dan nullability diuji.
- MIG-04: encrypted secrets tidak terlihat plaintext, hashed OAuth state unique.
- MIG-05: setiap tabel tercantum pada blueprint dengan fungsi fitur.


## G4: new required acceptance AG8-01–AG8-16

Run all 16 cases in `31_AGENT_CONTRACTS_AND_TESTS.md` and retain source URLs, pin hashes, policy outputs, humanizer diff, QAs, skip-state traces and 5 JPG dimensions. Old AC08 five-agent assertion is **superseded** by 8 roles; AC21 Humanizer now dedicated role, not internal function. G2 remains prerequisite. Skills unavailable -> explicit partial status, never pass silently.

