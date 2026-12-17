# Panduan Menjalankan Pengembangan AI Newsroom v6.2 di IDE dengan Codex

**Baseline:** 17 Desember 2026. **Sumber utama:** paket `AI_NEWSROOM_ENGINEERING_DOCS_V6_2_EIGHT_AGENTS_WITH_UI.zip`. Panduan ini adalah instruksi untuk membangun aplikasi, bukan klaim bahwa dependensi, OAuth, dan aplikasi sudah berhasil dipasang.

## A. Cara menyiapkan workspace di Windows

1. Buka IDE yang mendukung Codex (misalnya VS Code dengan ekstensi Codex). Buka **folder proyek kosong** yang akan menjadi root Laravel, misalnya `D:\Projects\ai-newsroom`. Jika folder sudah berisi kode, **jangan timpa**; audit dulu.
2. Ekstrak paket v6.2 ke `docs/specs/v6.2/`, **jangan menghapus** folder `integrations/social/`, `assets/screenshots/`, `reference_migrations/`, atau `config/` yang mungkin ada dalam arsip.
3. Salin `docs/specs/v6.2/AGENTS.md` ke root repo sebagai `AGENTS.md`. Dokumen v6.2 memiliki catatan historis; aturan terbaru nomor 19–22 mengungguli lima agent lama. Jangan otomatis menyalin contoh `.env` sebagai rahasia yang terpublikasi.
4. Pastikan EnvKit mengelola FrankenPHP, PHP, PostgreSQL, Redis, dan Node sebagaimana tersedia pada PC. **Gunakan service yang sudah disediakan pengguna; jangan memasang instance duplikat.** Catat versi PHP CLI dan PHP yang dipakai FrankenPHP secara terpisah.
5. Buat `.env` lokal sendiri dari template, berisi kredensial yang hanya tersimpan di PC. Simpan `.env`, token, dump DB, dan file rahasia di luar Git. Gunakan `.env.example` tanpa secret.
6. Buat repository Git dan commit awal setelah audit (jika belum ada), lalu lakukan satu branch/commit per fase. Jika menggunakan Codex di mode agent, batasi akses ke folder repo dan minta izin untuk tindakan destruktif, instalasi skill eksternal, akses internet yang berbiaya, OAuth live, dan publikasi.
7. **Penting:** kode aplikasi dan `docs/specs/v6.2` diletakkan dalam satu workspace agar Codex dapat membaca spesifikasi dan tangkapan layar UI, bukan hanya prompt chat.

### Contoh layout folder

```text
D:\Projects\ai-newsroom\
  AGENTS.md
  docs\
    specs\v6.2\
      00_README.md ... 32_AUDIT_V6_2.md
      assets\screenshots\...
      integrations\social\...
      reference_migrations\...
    audit\
    gates\
  app\              # Dibuat saat bootstrap Laravel
  resources\
  storage\app\      # Local storage Windows
  .env               # TIDAK di-commit
  .env.example       # Placeholder saja
```

> **Pengingat:** Laravel 13/PHP 8.5, React 19/Inertia/TypeScript/Tailwind 4, Windows/EnvKit/FrankenPHP, PostgreSQL+Redis sejak P1, Redis `queue:work` di Windows **tanpa Horizon**, local storage privat, G2 OAuth sebelum G3 RSS, delapan profil Hermes, dan lima JPG master **1080×1920 (9:16)**. Python 3.12 adalah preferensi untuk Hermes (wajib compatibility gate), dan target Laya.

## B. Prosedur penggunaan Codex: satu gate tiap sesi

1. Tempel `02_PROMPT_AWAL_CODEX.md` ke Codex.
2. Minta Codex **membaca dokumen referensi dahulu**, menghasilkan audit read-only, matriks file terkait, dan rencana file yang akan diubah. Jangan langsung meminta semua fitur dibangun sekali jalan.
3. Setelah G0 terbukti lulus, tempel prompt **G1** di bagian D. Periksa output dan test, kemudian lanjutkan berurutan hingga G6.
4. Pada setiap gate, minta ringkasan: **perubahan file, keputusan teknis, perintah dijalankan, hasil nyata, pengujian, hal yang belum diuji, bukti file, rollback**, dan status PASS / BLOCKED / PASS WITH EXTERNAL LIMITATION sesuai spesifikasi.
5. Jangan menandai layanan/fitur *berhasil* jika hanya mock yang lulus. Bedakan unit test, simulasi, dan live-provider test.
6. Simpan hasil audit per gate di `docs/gates/G0.md` ... `G6.md` agar pekerjaan bisa dilanjutkan pada sesi Codex berikutnya.

## C. Aturan penting yang selalu diberlakukan

- Gunakan **service EnvKit yang tersedia**, bukan Docker, Nginx, PHP-FPM, database SQLite/MySQL, atau Redis alternatif tanpa keputusan baru.
- Jangan jalankan `migrate:fresh`, `db:wipe`, `redis-cli FLUSHALL`, `key:generate --force`, atau rotasi token terhadap data pengguna.
- Migrasi database: rujuk `24_DATABASE_MIGRATION_BLUEPRINT.md` dan 12 referensi migrasi di paket; cek tumpang tindih migration bawaan Laravel / package, FK, unique, indexes, rollback, test database kosong **terpisah**.
- G0 harus menangani domain HTTPS callback **stabil**; `.test` saja tidak cukup untuk semua platform OAuth eksternal. Konfirmasikan aturan domain, PKCE/state, callback URL exact-match dari provider saat implementasi.
- G2 mewajibkan **empat konektor OAuth multi-account** (Instagram, Threads, Facebook Pages, TikTok), token encrypted, revocation/refresh, status permission; kebutuhan App Review eksternal tidak boleh disulap jadi berhasil.
- Gunakan **publikasi OFF** secara default. Agent tidak boleh mendapat access token sosial media dan tidak dapat memanggil publish API secara langsung.
- Semua media draft disimpan private secara default pada Laravel local disk Windows. Jika target API meminta URL yang dapat dibaca publik, buat jalur delivery HTTPS yang terlindungi dan memiliki masa berlaku yang sesuai.
- Di G4 bangun **8 logical Hermes profiles**, bukan 8 proses OS wajib dan bukan 13 agent Instagram. Workflow News → Trend (`last30days`) → Fact preflight → Instagram strategist → Creative → Humanizer ID → Fact final QA → render → review manusia → publishing strategy → official API → performance.
- `last30days` tidak boleh dipasang dengan bypass `--force` tanpa audit dan persetujuan. Repository Instagram asalnya skill Claude: port & uji adapter sebelum diklaim bekerja di Hermes. Pin commit SHA dan audit izin akses. Humanizer ID **agent tersendiri**.
- Master hasil renderer: **tepat 5 JPG 1080×1920**, lalu derivatif misalnya untuk Instagram feed jika diperlukan. Jangan sekadar crop teks menjadi 4:5.
- Laravel Horizon **tidak dijalankan pada Windows native**; gunakan Redis queue worker dan scheduler dengan supervisi sesuai layanan lokal. Untuk Linux produksi nanti dievaluasi terpisah.

## D. Prompt per release gate (salin SATU per tahap)

### G0 — Audit EnvKit dan HTTPS OAuth callback

```text
Lanjutkan AI Newsroom v6.2 pada gate G0 saja. Baca AGENTS.md, docs/specs/v6.2/12_ROADMAP_TRACEABILITY.md, 21_LOCAL_DEV_ENVKIT_FRANKENPHP.md, 23_CODEX_ENVKIT_CHECKLIST.md, dan 25_HTTPS_OAUTH_WINDOWS.md. Audit read-only Windows + EnvKit: project, Git, PHP CLI, PHP runtime FrankenPHP, PostgreSQL, Redis, Node, TLS/domain publik callback, dan syarat redirect URI tiap OAuth provider. Jangan instal service duplikat atau membuka secret. Implementasikan hanya scaffolding/probe HTTPS callback yang aman dan mock state+PKCE bila layak. Simpan bukti ke docs/gates/G0.md. Berhenti setelah G0; tunjukkan PASS/BLOCKED, gap dan keputusan yang perlu persetujuan.
```

### G1 — Fondasi Laravel, PostgreSQL, Redis dan UI awal

```text
Jalankan G1 hanya jika G0 sudah PASS. Baca 01_PRD.md, 03_ARCHITECTURE.md, 04_DATABASE_ERD.md, 09_SECURITY_RBAC.md, 22_REDIS_POSTGRES_STORAGE.md, 24_DATABASE_MIGRATION_BLUEPRINT.md, serta screenshot referensi UI. Bootstrap/rekonsiliasi Laravel 13 PHP 8.5, React 19 + TypeScript + Inertia + Tailwind 4, FrankenPHP EnvKit. Gunakan PostgreSQL dan Redis existing dari .env; queue:work redis di Windows, TANPA Horizon. Buat migrasi berdasarkan blueprint dan reference migrations dengan urutan FK, unik dan index benar; migrasi diuji pada DB tes kosong TERPISAH, bukan database pengguna. Buat auth/RBAC dan layout awal dashboard. Jalankan lint, PHP syntax, migration rollback test, Redis queue smoke test dan auth/403 tests. Dokumentasikan file dan bukti di docs/gates/G1.md. Stop sebelum OAuth G2.
```

### G2 — OAuth-first: koneksi akun resmi 4 platform

```text
Kerjakan G2 saja; fitur G3 RSS dilarang dimulai. Baca 19_SOCIAL_CONNECTOR_ARCHITECTURE.md, 20_OAUTH_FIRST_IMPLEMENTATION_PLAN.md, 25_HTTPS_OAUTH_WINDOWS.md, integrations/social/*.md, 05_API_CONTRACTS.md dan 11_TEST_PLAN.md. Bangun konektor official API Instagram, Threads, Facebook Pages dengan Page selector, dan TikTok login/PKCE secara berurutan. Sediakan connect/callback/status/disconnect, akun ganda tanpa overwrite, encrypted tokens, state nonce+PKCE bila berlaku, refresh lifecycle, capability matrix dan audit trail. Test exact HTTPS callback, csrf/state replay, expired token, permission limited, provider failure, reconnect dan UI. Jangan publish. Jangan klaim akun live connected bila belum ada developer apps/tester atau App Review. Tulis evidence per provider dan G2 sign-off di docs/gates/G2.md; status PASS/BLOCKED/PASS WITH EXTERNAL LIMITATION secara eksplisit. Berhenti sebelum G3.
```

### G3 — Radar Berita + RSS Auto-mapping

```text
Setelah G2 sign-off, implementasikan G3 dari 07_RSS_AUTO_MAPPING.md, 01_PRD.md, 02_BUSINESS_PROCESS.md dan 11_TEST_PLAN.md. RSS/Atom ingest, autodetect field, advanced manual mapping, canonical URL, dedup, feed status dan retry, Google Trends sebagai sumber opsional, audit source, proteksi SSRF dan rate limit. Buat dashboard Radar Berita dan test malformed feeds, duplicate entries, private IP/redirect attacks, dan source outages. Jangan memasang skill agent G4. Catat hasil docs/gates/G3.md; stop sebelum G4.
```

### G4 — Delapan Hermes agent, AI workflow, dan JPG

```text
Setelah G3 sign-off, jalankan G4. Baca 06_AGENT_ORCHESTRATION.md, 27_PYTHON_HERMES_LAYA_COMPATIBILITY.md, 29_EIGHT_AGENT_CONTENT_PIPELINE.md, 30_EXTERNAL_SKILLS_INTEGRATION.md, 31_AGENT_CONTRACTS_AND_TESTS.md, 26_RENDERER_9x16.md, 08_UI_UX.md. Implementasikan registry tepat 8 logical profiles, orchestrator Laravel, JSON schema handoff, input/output snapshots, retries+idempotency, AI Brain versioning, fact preflight+final QA, review queue. Instal Hermes/9Router/Laya dan skills HANYA setelah audit dependency, izin serta compatibility gate; Python 3.12 diprioritaskan tetapi jangan memaksakan Hermes bila tidak kompatibel. last30days dipisahkan dan dibatasi tool permission; adaptasi subset skill Instagram dari Claude, bukan pasang 13 agent; Humanizer ID adalah profil sendiri. Buat renderer 5 JPG master masing-masing 1080x1920 9:16, derivative reflow per provider, local private disk. Pastikan konten tidak terpublikasi. Jalankan AG8-01..16 dan test render dimensi, visual, immutable revision, QA-block. Simpan laporan docs/gates/G4.md; stop sebelum G5.
```

### G5 — Posting resmi setelah review manusia

```text
Setelah G4 PASS, bangun G5 dari 19_SOCIAL_CONNECTOR_ARCHITECTURE.md, 05_API_CONTRACTS.md, 11_TEST_PLAN.md dan 26_RENDERER_9x16.md. Publishing Laravel memakai official social provider adapters dengan izin/capability per akun, penyimpanan approval untuk revisi immutable, checklist akun tujuan, time-zone schedule, Redis jobs, rate limit, idempotency, retry/backoff dan remote reconciliation setelah timeout. Auto-publish tetap OFF sampai pengguna mengotorisasi pengujian atau aktivasi. Jangan pernah memberikan token OAuth ke Hermes agent. Siapkan per-account status dan Content Calendar; lakukan test mock dan live hanya bila diizinkan. Catat docs/gates/G5.md, stop sebelum G6.
```

### G6 — Analitik, learning, monitoring dan kesiapan operasional

```text
Setelah G5, implementasikan G6 dari 01_PRD.md, 12_ROADMAP_TRACEABILITY.md, 29_EIGHT_AGENT_CONTENT_PIPELINE.md, dan 11_TEST_PLAN.md. Ambil metrics official API dengan definisi platform masing-masing, status unavailable/null bila tidak tersedia, bukan 0; aktifkan role performance-learning untuk rekomendasi (tanpa edit live brain otomatis). Bangun monitoring queue/biaya/log ter-redact, alert, eksperimen editorial, backup PostgreSQL dan local storage, restore drill pada environment terisolasi, retensi data. Jangan memasang Horizon pada Windows native. Audit regresi G0-G6 dan tulis docs/gates/G6.md dengan daftar pekerjaan produksi yang masih harus dilakukan.
```

## E. Prompt untuk melanjutkan sesi Codex baru

```text
Ini adalah kelanjutan repository AI Newsroom v6.2. Baca root AGENTS.md, docs/specs/v6.2/00_README.md, docs/specs/v6.2/12_ROADMAP_TRACEABILITY.md, serta seluruh docs/gates/G*.md yang tersedia. Periksa git status dan perubahan aktual sebelum bertindak. Identifikasi gate terakhir yang punya bukti PASS, blocker terbuka, dan test yang gagal. Jangan mengulang atau menimpa pekerjaan yang sudah ada. Beri ringkasan kondisi repo lalu kerjakan HANYA task terkecil berikutnya pada gate yang sama/selanjutnya sesuai persetujuan. Jangan pernah skip G2 OAuth sebelum G3 RSS.
```

## F. Template bukti kelulusan tiap gate

```markdown
# Gate Gx — Nama fase
- Tanggal, environment, branch, commit:
- Status: PASS / BLOCKED / PASS WITH EXTERNAL LIMITATION
- Persyaratan dan acceptance criteria:
- Perubahan file & migration:
- Konfigurasi tanpa credential:
- Perintah yang benar-benar dijalankan:
- Hasil unit/feature/integration/live tests (pisahkan):
- Bukti screenshot/log ter-redact:
- Risiko, blocker, keputusan operator:
- Rollback aman:
- Gate berikutnya boleh dimulai? Ya/Tidak dan alasan:
```

## G. Kapan minta bantuan operator

Minta persetujuan eksplisit sebelum: memasang/upgrade service EnvKit, menjalankan skrip pihak ketiga, `--force` installer, memakai browser cookies, memasukkan rahasia/token, mendaftarkan callback OAuth resmi, membeli layanan API, melakukan perubahan destruktif di DB, menggunakan posting sungguhan, atau mengaktifkan auto-publish. Untuk hal lain Codex dapat mengerjakan per gate sesuai izin workspace.

## H. Hasil akhir yang diharapkan

Bukan hanya kode yang dapat dikompilasi: setiap gate punya **fungsi yang bisa diperagakan**, pengujian, perubahan database terukur, laporan keamanan, bukti kemampuan platform yang nyata, dan jejak Git. Desain v6.2 menjadi referensi; implementasi dan penyelesaian fitur hanya dapat dinyatakan berdasarkan tes pada lingkungan Anda.
