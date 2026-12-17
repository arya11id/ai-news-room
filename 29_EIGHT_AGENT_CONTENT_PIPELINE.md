# V6.2 — Orkestrasi Delapan Role Hermes dan Urutan Produksi Konten

**Status:** desain target (belum terpasang). Berlaku di G4/P4 **setelah G2 OAuth** dan G3 RSS. Satu Hermes runtime dapat memiliki delapan *logical role profiles*; bukan otomatis delapan proses/daemon. Laravel menjadi state-machine orchestrator; setiap handoff memerlukan JSON terstruktur dan bukti sumber.

## Mengapa tiga role baru?

1. `trend-research` memakai **last30days** untuk membaca sinyal diskusi publik *recent* (bukan pengganti RSS, bukan bukti fakta primer).
2. `instagram-strategist` mengadopsi **pilihan subskill** `instagram-agent-skill` untuk strategi carousel, ide hook, caption, perencanaan konten, serta analisis *performance*; tidak memasang 13 agent baru.
3. `humanizer-id` secara mandiri menjalankan Humanizer ID sesudah draft dibuat; memelihara fakta, angka, tanggal, nama, kutipan, atribusi; perubahan makna harus ditolak dan diulang.

## Registry 8 role yang aktif secara logis

| ID/Urutan utama | Role | Skill/kapabilitas | Output schema | Batasan |
|---|---|---|---|---|
| A1 | `news-intelligence` | RSS, Trends, web research deterministik | `news_analysis.v2` | Normalisasi dan shortlist kandidat; bukan publikasi |
| A2 | `trend-research` **BARU** | `last30days` | `trend_brief.v1` | Recency, URL bukti, sumber/provenance, coverage; social popularity ≠ kebenaran |
| A3 | `fact-editorial` | Pencarian bukti, checks primer, quality gate | `fact_report.v2`, `editorial_gate.v2` | Memeriksa sebelum penulisan dan sesudah humanizer |
| A4 | `instagram-strategist` **BARU** | adaptasi `ig-viral`, `ig-carousel`, `ig-caption`, `ig-plan`, opsional `ig-audit` | `instagram_strategy.v1` | Hanya strategi; `ig-reel/story/dm/comment/reply` bukan MVP carousel; tidak melakukan posting |
| A5 | `content-creative` | Hook, story outline, 5-slide JSON, arahan visual | `carousel_draft.v2` | Mengikuti brief dan fakta; tidak mengklaim tren tanpa sumber |
| A6 | `humanizer-id` **BARU** | Humanizer ID; linter bahasa Indonesia | `humanized_draft.v1` | Hanya style, tidak menambah fakta; trace perubahan |
| A7 | `publishing` | Penyesuaian strategi jadwal + account capability metadata | `publication_plan.v1` | Tidak boleh akses OAuth token atau mengirim post |
| A8 | `performance-learning` | Metrik yang sah, evaluasi konten, eksperimen | `learning_recommendations.v1` | Sesudah publikasi; perubahan brain mesti di-approve manusia |

**Catatan:** A3 `fact-editorial` dipanggil **dua kali** pada setiap workflow: `preflight` dan `final_qa`. Dengan begitu jumlah role tetap **8**, tetapi jumlah invocation normal **9** (ditambah opsi A7/A8 berdasarkan fase). A8 hanya relevan setelah analytics tersedia, dan A7 optional sebelum G5. Penomoran ini adalah urutan peran logis, bukan urutan time series mutlak A7/A8; lihat tabel berikut.

## Urutan konkret dalam satu job produksi

| Langkah | Caller | Input | Output & exit gate |
|---|---|---|---|
| 00 | Laravel Scheduler/RSS (P3) | sumber tersetujui | kandidat ternormalisasi, canonical URL, dedup |
| 01 | `news-intelligence` | kandidat RSS + metadata | shortlist layak, source provenance |
| 02 | `trend-research` | shortlist + topik, window 7/30 hari | `trend_brief.v1`, sumber/timeframe, `coverage` |
| 03 | `fact-editorial:preflight` | kandidat + trend brief | klaim terbukti/meragukan, gate editorial. BLOCK menghentikan draft |
| 04 | `instagram-strategist` | topik approved + audience/voice + trend | sudut konten, 3 alternatif hook dan skor, struktur carousel/caption |
| 05 | `content-creative` | strategy + evidence + template | 5-slide **master copy** + caption/hashtag + visual brief |
| 06 | `humanizer-id` | draft versi immutable | hasil humanized beserta diff dan preserved facts |
| 07 | `fact-editorial:final_qa` | hasil Humanizer + bukti + creative | PASS/REVISE/BLOCK; reverify substantive edits |
| 08 | Laravel render worker | approved-for-render revision + template | 5 JPG master **1080×1920 9:16** + checksum; varian target terpisah |
| 09 | Editor manusia | preview, fakta, sources, slide/caption/asset, tujuan | approve immutable revision; edit mengulang QA/render bila perlu |
| 10 | `publishing` (G5) | approved revision + account capability metadata | jadwal dan adaptasi saran, **bukan** direct publish |
| 11 | Laravel social adapters (G5) | explicit approval + token backend | post per selected account, retry/reconcile; default OFF |
| 12 | `performance-learning` (G6) | actual metrics per account | rekomendasi dan eksperimen butuh persetujuan |

**Bila `last30days` tidak tersedia:** Tandai `trend_research.status=unavailable`, jangan membuat metrik engagement palsu; lanjutan dapat memakai RSS/trends dengan label coverage `partial`, atau meminta editor menyetujui fallback; kebijakan editorial menentukan kategori yang wajib full-research. **Bila Instagram skill tidak tersedia:** gunakan strategi internal fallback diberi label; konten untuk Threads/FB/TikTok tidak boleh otomatis menyalin klaim optimasi Instagram sebagai aturan platform lainnya. **Bila Humanizer gagal:** tahan di `needs_humanization`/review dan jangan bypass final QA.

## Diagram sequence

```mermaid
flowchart TD
  S["Laravel RSS / News candidates"] --> A1["A1 News Intelligence"]
  A1 --> A2["A2 Trend Research / last30days"]
  A2 --> A3["A3 Fact Editorial / preflight"]
  A3 -->|pass| A4["A4 Instagram Strategist / ig skills"]
  A3 -->|blocked| X["Manual review / stop"]
  A4 --> A5["A5 Content Creative / 5 slides"]
  A5 --> A6["A6 Humanizer ID"]
  A6 --> QA["A3 Fact Editorial / final QA"]
  QA -->|pass| R["Playwright / JPG master 1080x1920"]
  QA -->|revise| A5
  R --> H["Review oleh manusia / pilih akun"]
  H -->|approved| A7["A7 Publishing Strategy"]
  A7 --> LA["Laravel Official Social APIs"]
  LA --> A8["A8 Performance Learning"]
```

## Kualitas, state, idempotensi

- `workflow_runs.correlation_id` mengikat step; `workflow_events` merekam stage/kegiatan; `agent_runs` berisi agent_definition_id, schema_version, model, duration, cost, snapshot, bukan token. `agent_definitions.skill_manifest` menyimpan versi skill, commit SHA, mode disabled/ready/partial.
- `agent_runs` unique run correlation tidak disyaratkan pada DB awal; orchestrator harus membuat idempotency key per `(workflow_id, stage, input_revision_sha, brain_release_sha, skill_revision)` di Redis+DB workflow event agar retry tidak menghasilkan konten ganda; runtime lock tidak menggantikan audit DB.
- Semua output disimpan sebagai snapshot immutable, di-JSON-schema validate sebelum dispatch; kegagalan QA ulang paling banyak dua kali otomatis, sesudahnya `manual_review`.
- Angka *engagement* dari skill luar disimpan dengan timestamp, URL, platform, observed_at, dan alat pengambilan; angka bisa berubah/parsial, bukan indikator faktual.
- Fokus format MVP: lima slide vertical master 9:16, **Instagram Feed derivative 4:5 / format yang didukung API**, reflow tanpa memotong fakta.
- Per platform caption/hashtag/CTA disesuaikan terpisah; skill Instagram hanya mengusulkan optimasi Instagram, tidak mengubah urutan editorial universal.
- A8 tidak berjalan jika metrik tidak tersedia; `null` bukan 0.
