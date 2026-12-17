> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# Roadmap, Release Gates, dan Traceability — v6.1

## Aturan rilis yang mengikat
**Tidak boleh memulai fitur P3 News Discovery sebagai milestone terima sebelum G2 OAuth selesai.** ‘Selesai’ = semua pengujian provider mock lulus, integrasi nyata menggunakan akun tester **sepanjang akses provider tersedia**, dan setiap keterbatasan App Review diberi status `limited/awaiting_review`, bukan `passed-publish`. Ketiadaan approval TikTok Direct Post bukan alasan untuk mengklaim posting berhasil; pengembangan P3 tetap boleh dilanjutkan jika kemampuan OAuth login/identitas dan fallback mock teruji serta blocker eksternal tercatat dan disetujui product owner. Gate G2 dapat berstatus **PASS WITH EXTERNAL LIMITATION** (tertulis), bukan silently skipped.

| Gate | Fase | Deliverable | Bukti kelulusan | Melanjutkan |
|---|---|---|---|---|
| **G0** | **P0** | Audit Windows/EnvKit, FrankenPHP PHP web/CLI, PostgreSQL/Redis, **domain callback HTTPS stabil**, callback probe dan pendaftaran redirect di provider, safety | OAuth callback exact URL, TLS valid publik, firewall/secret containment, mock callback berhasil; provider registration feasibility dicatat | P1 |
| **G1** | **P1** | Laravel 13, React/Inertia/Tailwind, PG + Redis Queue/Cache/Lock, auth/RBAC, migration core+OAuth, `queue:work` Windows | PostgreSQL migration clean pada empty test DB; Redis jobs, lock, auth 403; **tidak menjalankan Horizon Windows** | P2 |
| **G2** | **P2A–E** | **OAuth multi-account 4 provider**: Instagram, Threads, FB Page picker, TikTok Login; token lifecycle, scopes, audit, capabilities | AC-SOC-01..18, dua identitas tiap provider (atau permission-limited dengan bukti dan sign-off), token tidak bocor, URL callback aktual | **P3** |
| **G3** | **P3** | RSS/Atom Auto-Mapping, preview, dedup, Radar Berita | AC05A–C, SSRF, malformed feed, batch isolation | P4 |
| **G4** | **P4** | 9Router, Hermes 8 roles, Laya, Humanizer, AI Brain, renderer master 5x1080×1920 JPG dan derivatives; Antrian Review | Compatibility Python resolved; JSON contracts; AC07A–E; renderer pixel/snapshot test; no live publish | P5 |
| **G5** | **P5** | Social publishing per selected account, approval immutable, idempotency, schedule/calendar | sandbox/test authorized post, media HTTPS provider verification, remote reconciliation after timeout | P6 |
| **G6** | **P6–P8** | Analytics, learning, template editor, monitoring, backup/restore | AC10, AC17, AC18 dan restore drill | operational maturity |

### Urutan P2 wajib
P2A Instagram → P2B Threads → P2C Facebook Pages + selector → P2D TikTok Login/PKCE → P2E konsolidasi multi-account dan sign-off **G2**. Draft/posting tetap OFF. OAuth provider harus dapat menyimpan lebih dari satu akun yang sama tanpa overwrite. Semua connection states `connected`, `connected_limited`, `reauth_required`, `pending_app_review`, `revoked`, `error`. Publishing capability terpisah dari connection state.

### Readiness policy
- App Review adalah dependensi pihak ketiga: jangan mengarang izin. Jika provider menolak login bahkan pada tester, G2 tidak pass hingga mock + pembatasan yang dibenarkan product owner dicatat; screenshot UI tidak menggantikan bukti callback.
- P0 harus menghasilkan **alamat domain HTTPS tetap**; tunnel acak tanpa izin redirect provider tidak dianggap selesai.
- G1 Redis+worker Windows, Horizon di Linux nanti; tidak ada program migrations destructive.
- G4 master render 9:16 + derivative per-platform.

### Traceability baru
| Keputusan/AC | Dokumen | Implementasi | Test |
|---|---|---|---|
| HTTPS OAuth | `25_HTTPS_OAUTH_WINDOWS.md` | provider registry, callback endpoints, secure session | TLS/redirect/state tests G0/G2 |
| 4 provider multi-account | `19_SOCIAL_CONNECTOR_ARCHITECTURE.md`, `integrations/social/*` | P2A–E | AC-SOC-01–18 |
| Redis sejak P1 | `22_REDIS_POSTGRES_STORAGE.md` | `queue:work redis` | ENV-02–04 |
| Migration lengkap | `04_DATABASE_ERD.md`, `24_DATABASE_MIGRATION_BLUEPRINT.md`, `reference_migrations/*` | ordered schema | FK/index/rollback schema tests |
| 8 agent + Python versions | `06_AGENT_ORCHESTRATION.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md` | adapter/services | integration smoke/schema G4 |
| Master JPG 9:16 | `26_RENDERER_9x16.md` | Playwright + derivatives | AC-RENDER-01–12 |
| Review/Publish | `01_PRD.md`, `02_BUSINESS_PROCESS.md` | state machines | AC07, AC22, AC23 |


## Release gate adjustment v6.2

**G0–G3 unchanged. G2 OAuth-first remains mandatory.** G4/P4 additional deliverables: 8 Hermes logical roles (including last30days-based Trend Research, Instagram Strategist adapted skills, Humanizer ID dedicated); security review/upstream version pin; 3 agent JSON output contracts, 16 acceptance tests, final QA after Humanizer. G4 cannot PASS before evidence/capability tests. G5 Official API posting still Laravel-only; G6 social analytics and experiment automation. Existing G4 line "5 roles" superseded by this statement. Role-specific install is at G4, not a new P2 requirement.

