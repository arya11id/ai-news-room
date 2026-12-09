# Business Process, SOP & State Machines

## BP-01: Sumber RSS (tanpa mapping wajib)

1. Admin menambahkan nama, URL, bahasa/negara, tipe RSS/Atom/Trends.
2. Laravel **test-fetch** dengan keamanan URL, batas byte, batas waktu; deteksi XML RSS 2.0, Atom, namespace.
3. Parser memetakan fields otomatis (lihat `07_RSS_AUTO_MAPPING.md`) dan menampilkan contoh 3–5 entri; `title + canonical_url` wajib untuk kandidat yang dipakai.
4. Jika berhasil: simpan source + mapping detected + evidence + health. Jika gagal: simpan draft source dengan diagnostic; Advanced Mapping dan URL perbaikan tersedia, tetapi tidak memaksa user memetakan setiap source.
5. Scheduler memakai source aktif, mencatat fetch attempts dan update status kesehatan; tidak menghapus data historis saat source dinonaktifkan.

## BP-02: Discovery hybrid agent-driven

1. Laravel Scheduler menjalankan `DiscoveryRun` saat active window dan autopilot policy mengizinkan.
2. News Intelligence via Hermes dapat **memilih tools** `feed.fetch`, `trends.query`, `web.search` berdasarkan brain dan budget. Implementasi tools deterministik menarik/parse XML, bukan mengirim XML mentah ke LLM.
3. Laravel menormalisasi, melakukan exact URL hash / GUID / canonical dedup; semantic clustering dapat dibantu A1.
4. Laya memberikan rekomendasi prioritas `auto/review/abstain` jika versi layanan mendukung, dalam shadow mode dahulu; hasilnya tidak pernah menjadi izin posting.
5. A1 menilai kandidat, dengan skor dan penjelasan; A2 melakukan verifikasi berbasis evidence. Berita tidak layak masuk Radar/arsip atau manual review.
6. Jika mode dan ambang mengizinkan, dispatch A3 membuat draft. Worker non-AI merender JPG versi konten.
7. Jika Hermes down, fallback polling RSS deterministik tetap dapat menyimpan kandidat yang belum dinilai, tanpa melakukan creative/publishing otomatis.

## BP-03: Produksi dan review

1. A3 menghasilkan JSON struktur 5 slide: slide 1 cover (foto sumber/upload, hook/headline), slide 2–4 isi, slide 5 penutup/CTA follow/subscribe, caption + hashtags + referensi asset.
2. Humanizer ID menyesuaikan gaya bahasa tanpa mengubah fakta; A2 melakukan quality check akhir.
3. Laravel membuat `content_revision`, snapshot brand/template/Brain, dan render job; JPG disimpan per slide dengan checksum.
4. Draft tampil di Antrian Review dengan preview dan checklist fakta/sumber topik.
5. Editor boleh edit slide, foto, caption, hashtag, catatan tim. Mengubah visual menandai `render_stale`; simpan & render ulang; perubahan caption-only tidak butuh JPG baru kecuali ikut tercetak pada slide.
6. Editor mencentang akun social yang sudah tertaut dan sesuai format, lalu approve per revision. Konten berisiko tinggi memerlukan human override berizin dan catatan alasan; kebijakan hard block tidak dapat dilewati.

## BP-04: Publikasi multi-account

1. Target publikasi per account dibuat dari pilihan editor, dengan `schedule_at` per destination dan timezone ditampilkan Asia/Jakarta, disimpan UTC.
2. Laravel mengecek approval+render version match+quality gate+token/platform scopes.
3. Publishing strategy A4 (opsional) menyarankan jadwal/caption; **Laravel yang memanggil official social APIs**, tidak memberikan token kepada agent.
4. Setiap target punya attempt, external id, error, retry idempotent. Status unknown-after-timeout harus direkonsiliasi sebelum retry untuk menghindari posting ganda.
5. Kalender memuat satu entry per account+schedule; analytics menautkan post external id.

## BP-05: Analytics & learning

1. Laravel mengambil metrik sesuai API scopes dan menyimpan snapshot bertimestamp. Data unavailable bukan angka nol.
2. A5 menganalisis hasil vs prediksi, membangun rekomendasi perbaikan Brain/scoring/slot jadwal.
3. Perubahan policy/Brain selalu melalui draft, review, publish version; tidak ada self-modification otomatis.

## State machines terpisah

```
editorial: candidate -> draft -> needs_review -> approved | rejected
render: queued -> rendering -> ready | failed; changed revision -> stale -> queued
publish_target: draft -> scheduled|queued -> publishing -> published | failed | uncertain | cancelled
agent_run: queued -> running -> succeeded | failed | timed_out | cancelled
source_fetch: queued -> fetched|partial|failed ; source_health = healthy|partial|unhealthy
```

## Mode automasi

- **Manual**: source polling dapat dicadangkan sesuai konfigurasi; A1/A3 hanya via perintah manual. Definisi default harus ditampilkan jelas pada UI.
- **Semi otomatis**: scouting/evaluation otomatis, draft/review membutuhkan approval human.
- **Otomatis penuh untuk draft**: scouting→A3→render otomatis. `auto_publish` tetap kontrol terpisah (OFF default) dan selalu tunduk pada hard quality gates.
- Global autopilot OFF menghentikan jobs otomatis baru, **bukan** menghentikan jobs yang sudah melakukan panggilan publikasi secara tidak aman; gunakan cancellation guard dan reconcile.

## Operational SOP

Admin audit sources/fetch failures, edit mapping bila perlu, cek Radar, review fact evidence, final render, centang tujuan, approve, schedule, monitor publish+analytics. Insiden critical: pause auto-publish, nonaktifkan source/agent bermasalah, simpan trace dan revisi policy.
