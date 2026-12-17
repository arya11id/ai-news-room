# V6.2 — Integrasi Skill GitHub ke Hermes (security first)

**Sumber diperiksa 17 Desember 2026**:
- `https://github.com/mvanhorn/last30days-skill` — dokumentasi pemasangan Hermes pada `HERMES_SETUP.md`, spesifikasi `skills/last30days/SKILL.md`.
- `https://github.com/Jakeschincariol/instagram-agent-skill` — **13 Claude skills**, MIT; perlu port/adapter ke Hermes, **tidak diasumsikan plugin Hermes native**.
- Humanizer ID: skill proyek internal yang sebelumnya disepakati; sumber/version/antarmuka validasi aktual oleh Codex saat integrasi.

## A. Trend Research — last30days

Repo *last30days* mencakup pencarian diskusi beberapa sumber publik dan optional API. Dokumentasi Hermes resminya di repo menyarankan:

```powershell
# Perintah ini DIJALANKAN hanya setelah operator meninjau source/commit & hasil scanner:
hermes skills install mvanhorn/last30days-skill/skills/last30days --force
hermes skills list
```

**Peringatan:** Repo menjelaskan bahwa hasil scan dapat menghasilkan `caution` dan perlu `--force`; **jangan jalankan `--force` secara otomatis dari Codex**. Operator wajib membaca kode dependensi, dampak baca browser cookies, network endpoint, dan izin subprocess. Jika scanner menilai `dangerous`, **jangan bypass**. Dokumentasi repo memberi alternatif copy manual; itu pun harus melalui review kode keamanan. Repo menuntut installer **path penuh**, bukan raw `SKILL.md`, agar `scripts/lib` tidak hilang.

- Install pada profile Hermes khusus research, tanpa akses token sosial/OAuth, `.env` Laravel, atau drive rahasia.
- Disable cookie auto-import/browser session by default. Pakai sumber legal/public dan token service terpisah kalau memang sudah disetujui.
- Lock commit SHA/version, SHA256 manifest, provenance, egress allowlist, timeouts, budget, no arbitrary shell tools.
- Skill memerlukan Python **3.12+**; berbeda dari syarat runtime utama Hermes. Python 3.12 untuk menjalankan script skill bisa terpisah dari Python Hermes; **jangan menyimpulkan bahwa seluruh Hermes compatible Python 3.12 hanya karena skill ini mendukungnya**.
- Untuk Windows: perintah/panduan repo yang memakai bash, `which`, `brew`, `ln -s` tidak boleh di-copy mentah; Codex menyiapkan PowerShell-compatible test atau isolasi runtime yang diizinkan setelah pemeriksaan environment.
- Jika Reddit/YouTube/X/TikTok tidak tersedia/berizin, output harus `coverage.partial`, bukan klaim riset lintas semua sumber sukses.

## B. Instagram Strategist — instagram-agent-skill

Repo asal mengiklankan 13 **Claude skills**, bukan 13 profil Hermes. **Pilihan untuk MVP carousel**:

| Skill asal | Fungsi pada role Hermes | Gate |
|---|---|---|
| `ig-viral` | trend/format referensi Instagram | bukti/URL, tanpa scraping login tak berizin |
| `ig-carousel` | susunan cover, isi, CTA, swiping | adaptasi dari 4:5 source ke master 9:16 + variant 4:5 |
| `ig-caption` | caption yang nyaman untuk preview feed | lint check, karakter, fakta |
| `ig-plan` | rencana editorial/slot Instagram | saran saja, bukan publish |
| `ig-audit` | pembelajaran dari metrik asli | tunda ke G6, sambungkan via `performance-learning` |

Komponen berikut **bukan MVP**: `ig-reel`, `ig-story`, `ig-profile`, `ig-comment`, `ig-reply`, `ig-dm`, `ig-repurpose` dan **`ig-human` sengaja tidak dipakai agar tidak tumpang tindih dengan Humanizer ID**. Penambahan di masa depan memerlukan izin/perancangan fitur baru.

- Review file Markdown masing-masing skill dan script pendukung, license/permissions, lalu *port* ke format SKILL.md Hermes yang sesuai versi; jalankan satu per satu di sandbox, bukan `git clone` langsung ke folder eksekusi produksi.
- GitHub repository menyebut jalur instalasi **Claude** `~/.claude/skills`, bukan perintah Hermes. Jangan menyatakan instalasi Hermes langsung sudah didukung.
- Skill memilih **saran kreatif** tanpa mengeksekusi API posting. Tidak mendapat token atau inbox/DM.
- Jangan menggunakan `ig-human`: dedicated `humanizer-id` adalah satu sumber resmi penulisan bahasa Indonesia; hasilnya diperiksa ulang A3.
- Optimasi hook tidak boleh membuat clickbait menyesatkan atau meningkatkan klaim tanpa evidence.

## C. Humanizer ID — agent mandiri

Profile `humanizer-id` melakukan 1 langkah spesifik: perbaiki keterbacaan bahasa Indonesia, hilangkan frasa kaku, pertahankan tone brand dan setiap proposisi yang dapat diverifikasi. Output: teks sebelum/sesudah, diff, `preserved_entities` (nama, angka, tanggal, kutipan), warning jika perubahan substansial, `humanized_draft.v1`.

- Skill versi internal **tidak diklaim sebagai package pip siap instal**; gunakan Brain/skill artifact proyek yang sudah direview dan berversi.
- Tidak boleh mengubah sumber, menambah klaim, menghapus disclaimer, menyesuaikan angka/URL, menambah testimonial palsu, atau menerjemahkan kutipan sebagai verbatim.
- Jika substantive_diff terdeteksi, hasil dikembalikan ke content creative dan final QA, bukan diapprove otomatis.

## D. Tool access policy

| Role | Allow | Deny |
|---|---|---|
| `news-intelligence` | RSS/Trends deterministic metadata | shell, publish, raw secrets |
| `trend-research` | approved public research sources, query with budget | browser cookies, OAuth, private repos, arbitrary shell |
| `fact-editorial` | source and evidence verification | publish, credential access |
| `instagram-strategist` | approved skill adapter, brand/metrics summary | Instagram inbox/DM, posting, credential access |
| `content-creative` | approved sources and templating | unapproved browsing/publish |
| `humanizer-id` | sanitized creative draft, voice guides | web, posting, DB mutation |
| `publishing` | public account capability summary | tokens and post endpoints |
| `performance-learning` | metrics aggregates, experiment summaries | deploy brain changes, token access |

## E. Verification before G4 sign-off

Skill provenance: repo URL, license, commit SHA, file hashes, scan verdict, direct/indirect dependency list, version in `agent_definitions.skill_manifest`. Run `last30days` with real and empty-source trials; compare output recency/URLs. For Instagram skill, run dedicated regression on 5-slide carousel and caption. Run Humanizer with names/dates/percentages and ensure invariant preservation. Mock if upstream API unavailable but never claim production skill was successfully executed.
