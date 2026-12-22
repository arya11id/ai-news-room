> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# AGENTS.md — Codex Project Policy v6.1 (Windows / EnvKit / FrankenPHP / Redis)

These instructions are the current engineering baseline, superseding older server and queue defaults.

1. **Environment:** Development on **Windows + EnvKit**. Use **FrankenPHP**, not Nginx/PHP-FPM. Check actual runtime PHP version of FrankenPHP and CLI separately. Laravel 13 / PHP 8.5 target.
2. **Frontend:** React 19 + TypeScript + Inertia.js + **Tailwind CSS 4 only**. Prefer modular, accessible components; respect UI screenshots in `assets/screenshots/`.
3. **Data:** PostgreSQL is authoritative; Redis is used **from phase one** for queue/cache/locks. **On native Windows use `php artisan queue:work redis` and Laravel scheduler, not Horizon.** Horizon is reserved for a compatible Linux environment after verification. Sessions use Laravel database.
4. **Reuse EnvKit:** User provides PostgreSQL/Redis local connection settings. Never install duplicate PostgreSQL/Redis/web services or replace EnvKit configs without approval. Read `.env` privately; never print or commit secrets.
5. **Storage:** Use Laravel `local` disk and relative paths. Draft JPG/private media stays private. Development files live on Windows PC. Production storage is **different** and not assumed mounted from Windows.
6. **AI:** Exactly **eight** Hermes role profiles: news-intelligence, fact-editorial, content-creative, publishing (optional), performance-learning. 9Router, Laya, Humanizer ID installed/integrated after appropriate OS audit and permission. No assumption services are already installed.
7. **OAuth first:** P0 local audit and fixed public HTTPS OAuth callback, P1 base app/auth, P2 multi-account Instagram/Threads/Facebook Pages/TikTok OAuth, P3 RSS auto-mapping, P4 AI/render/review, P5 publishing, P6 analytics. OAuth connection alone does not imply posting permission.
8. **Publishing security:** Auto-publish OFF by default. No agent access to OAuth tokens or raw publish APIs. Production posting only after review, account-specific authorization and explicit human go/no-go.
9. **Reliability:** Idempotent publishing, immutable revisions, separate review/render/publish state; validation and retry controls. No destructive migrations, key rotations or Redis FLUSHALL.
10. **Development protocol:** First read `00_README.md`, `21_LOCAL_DEV_ENVKIT_FRANKENPHP.md`, `22_REDIS_POSTGRES_STORAGE.md`, `23_CODEX_ENVKIT_CHECKLIST.md`. Then other specs. Audit read-only before implementing. Tests+evidence required for 'done'.
11. **Providers:** 4 official provider adapters. Verify current SDK/API/scopes against provider docs, preserve callback state and token encryption, do not fake approvals.
12. **Data sources:** RSS/Atom auto-detect and auto-mapping with preview. Media scraping SSRF guarded; source content untrusted. Quality gates cannot be bypassed by Laya or model output.
13. **Visual references:** `08_UI_UX.md`, `16_UI_REFERENCE_CATALOG.md`, `17_UI_IMPLEMENTATION_GUIDE.md`; 8 agent labels and social-account checkboxes supersede legacy screenshots.
14. **Production:** Ubuntu VPS without Docker is a separate future target; recommend FrankenPHP if supported and verified. No server changes without explicit authorization.

15. **Version gates:** Laya Python 3.12; Hermes 3.12 is an unverified preference and must pass official dependency compatibility. Do not pin unsupported latest Hermes to 3.12; record approved fallback.
16. **Visual contract:** Exactly five master JPG each 1080×1920, 9:16. Publish derivatives per target (e.g., Instagram feed 4:5) with reflow.
17. **Data contract:** DB blueprint and reference migrations are exhaustive design templates; reconcile existing Laravel migrations and inspect empty test DB prior to execution.
18. **Milestones:** Complete G2 OAuth sign-off before P3 RSS; do not conflate social OAuth readiness with permission to publish.



19. **V6.2: EIGHT logical agent roles**: news-intelligence, trend-research (last30days), fact-editorial, instagram-strategist (subset of IG skill ported to Hermes), content-creative, humanizer-id (dedicated), publishing, performance-learning. Supersedes older five-role policy above. Do **not** deploy 13 IG skills as agents.
20. **Stage order:** News → Trend → Fact preflight → IG strategy → Creative 5 slides → Humanizer ID → Fact final QA → render 5x1080×1920 → review → optional publishing plan → Laravel official API publish → performance learning. See `29_EIGHT_AGENT_CONTENT_PIPELINE.md`.
21. **Third-party skills:** audit and pin GitHub commit; do not execute `--force` scanner bypass, browser cookie import, or remote scripts without operator approval. Claude-specific IG skills require Hermes adapter, not assumed native. See `30_EXTERNAL_SKILLS_INTEGRATION.md`.
22. **Acceptance:** G4 must pass AG8-01..16 in `31_AGENT_CONTRACTS_AND_TESTS.md`; old five-agent checks are superseded. G0–G2 OAuth-first is unchanged.

23. **Memori Obsidian (instruksi operator 21 Desember 2026):** Sebelum setiap proses kerja, baca `obsidian/ia-news/00-Indeks.md`, `01-Status-Proyek.md`, `02-Keputusan-Operator.md` dan catatan proses terkait. Setelah setiap proses, termasuk kegagalan, pemulihan atau perubahan keputusan, perbarui status dan tambahkan catatan ke jurnal bertanggal di vault yang sama. Catat tujuan, perubahan, hasil uji, batas bukti, blocker dan langkah berikutnya. Baca ulang catatan yang ditulis sebelum menyerahkan hasil. Jangan menyimpan secret, token, kode OAuth, cookie, salinan .env atau data pribadi. Catatan adalah konteks historis, bukan pengganti instruksi terbaru operator, spesifikasi v6.2 atau pemeriksaan repo aktual. Pertahankan catatan lama dan pengaturan .obsidian milik operator.

