> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# Screenshot Asset Manifest

| Asset | SHA-256 |
|---|---|
| `01-social-account-settings.webp` | `bfe8a65214a9f83347e5e6561e800fecbff3ad1a66760fae881e8d9a0ddee95c` |
| `02-ai-automation.webp` | `4b7b4f5b0c8769c7f86cb9fcf7e6b97cd91d250cfe1d410e9474f2fbbcd79234` |
| `03-brand-identity.webp` | `0c7e38ed4c20cb89990d9e9d8d12811fb740b45fb065d4f1421a18a319797df5` |
| `04-team-access.webp` | `9fff24f081f2006dc9e2f9e23f4f85d7a4eb969c408cac759fc1b0b68489e157` |
| `05-news-sources.webp` | `9c84fd2a419f3a97ff50779a776d8dd905f35d23629d53d95d1538a2d3ef93de` |
| `06-ai-brain-studio.webp` | `e0c9c3d2ad1fcbe6fca22cde7e6ad78c54f2b938a59e0365606ccfee41d8f4a8` |
| `07-review-queue.webp` | `a366e54f0f3b422e82d5b00d7f218492851f51a5ad0c93f39bbc9d9418168a25` |
| `08-review-render-preview.webp` | `1e647a18a082c2a3044e417a123c04226df59e5a568d13b6a4d648c063decd96` |
| `09-review-actions-original.webp` | `43decbb40944923ccb3731f133d0d84ebb3ca7cd54386f6e4b4eaef6c5e416d1` |
| `10-review-slide1-cover.webp` | `40516aedd4e322a3b3d6a2fd9777f3eaa9bdc81176628b3bab09b3b0bc5e82fe` |
| `11-review-slide2-body.webp` | `08befbaecac604a56c92ffb5ffb3b084c91105e4afbe54fcad45041623012839` |
| `12-review-slide5-closing.webp` | `f447e5c48f2c10cc4aaf34b0456d9d4033bef6e76fef1d34af8b8ac92ebeb4f8` |
| `13-review-caption-save.webp` | `1bef975261143c413f30d7bf07bb3b121af5c45196c31c296c7140e31768aa81` |
| `14-review-download-render.webp` | `d5c49e508298b98b4f78484d0e9d0e07d01764f9a478a5a6cace0923289ab549` |
| `15-review-fact-source.webp` | `1fc6eabb7f09ae0ac51262370d9f12e62bf2e29fc747e758adc5d0d209a30b93` |
| `16-review-posting-actions.webp` | `646edd53bf4f77ebb8a0e069ca539910c7f090b9d281007fc4d32e1a693dc9ec` |
| `17-newsroom-dashboard.webp` | `b752b8ce8818b13a0945ec5eed93226808f6ce086f2f3a107a43f6da5a7ee151` |
| `18-newsroom-agent-logs.webp` | `7e48b28c8ece98d5ed14f2a9d5f404b05fc112bac33f5b97990d8a582a13493a` |
| `19-content-calendar.webp` | `7e7a47f5f47415850343026cfc75b9afe550f1b4bd600ea062d4c4f6c571da03` |
| `20-social-analytics.webp` | `aeaaaecaaf34501001d49a87151573216bf139dac9aaa899be57e69016675505` |

- `assets/screenshots/oauth-threads-consent-repliz-reference.webp` — contoh tampilan OAuth consent Threads pihak ketiga; sumber referensi UX, bukan komponen UI aplikasi yang perlu direplikasi.
