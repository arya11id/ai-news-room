> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# Renderer JPG Carousel Master 1080×1920 (9:16) — Contract v6.1

## 1. Rancangan utama
- Tepat **lima slide per draft**: S1 cover/hook, S2–S4 isi, S5 kesimpulan + CTA/follow.
- **MASTER** tiap slide: JPG `1080×1920`, rasio `9:16`, orientation portrait, sRGB/RGB, kualitas awal 85–92%, metadata stripped, orientasi tidak bergantung EXIF.
- Laravel mengirim `content_revision_id`, `template_revision_id`, `brand_snapshot`, media asset IDs dan teks ke renderer Playwright/Chromium terisolasi. Render bukan tugas LLM.
- Canvas fixed CSS `width:1080px;height:1920px;overflow:hidden`; viewport deviceScaleFactor 1 (atau ekspor pas ukuran yang diminta). Tunggu loaded images dan `document.fonts.ready`, hentikan jika font atau gambar utama gagal. `screenshot({type:'jpeg',quality:90})`/konversi, lalu baca file dimensions dengan image decoder.
- Slide 1 cover: foto sumber berizin atau upload, hook/headline. S2–S4 konten berita. S5 penutup + CTA dari Brand Brain. Caption/hashtag tersimpan di DB dan **tidak otomatis di-hardcode ke gambar**.
- Media awal private, revisions immutable; caption-only edit tidak merender gambar tetapi mengubah metadata post. Setiap visual edit menandai render `stale` dan memerlukan re-render + reapproval.

## 2. Publish variants per platform (WAJIB)
**JPG master 9:16 adalah format penyimpanan/editorial, bukan bukti bahwa seluruh provider menerima rasio tersebut.**
| Tujuan | Variant awal | Aturan |
|---|---|---|
| TikTok photo carousel | `1080×1920`, 9:16 bila resmi didukung dan API permission tersedia | `media_assets` via verified HTTPS URL, periksa parameter dan domain TikTok terbaru |
| Instagram Feed carousel | **1080×1350, 4:5** default (atau ukuran lain yang diverifikasi endpoint versi aktif) | Reflow layout dari data teks/layer; **jangan center-crop master** yang membuat teks hilang |
| Instagram Stories | 1080×1920 bila supported use-case/account | Bukan identik dengan Instagram carousel feed |
| Facebook Pages | variant berdasarkan Graph API media type/capabilities | Preflight per Page, tidak mengasumsikan carousel story format |
| Threads | variant berdasarkan API media capabilities | Validator sebelum job publish |

Implementasikan `RenderMaster` dan `RenderVariant(destination)` menggunakan **sumber data yang sama**, dua template layout dengan constraints berbeda; jangan men-resize 9:16 tanpa menata ulang. Simpan `render_assets` per revision+destination profile, sha256, dimensions dan byte length; Publish Target menunjuk exact approved revision dan variant.

## 3. Layout constraints
- Safe area master contoh: 72 px kiri/kanan, 90 px atas, 150 px bawah (config per template; disempurnakan melalui snapshot).
- Kicker tidak overlap headline, foto punya focal point (x/y), crop terkontrol, slide tubuh teks membatasi karakter dan overflow fail, auto-fitting dibatasi ukuran minimum yang dapat dibaca.
- Hindari teks kecil dan overlay yang menghalangi teks, kontras & aksesibilitas. Font file berlisensi tersimpan internal, tidak ikut dipublikasikan sebagai file unduhan.
- Jika template gagal memenuhi safe-area, job harus gagal dengan `TEXT_OVERFLOW` atau `ASSET_LOAD_FAILED`; jangan hasilkan JPG yang terlihat sukses tetapi terpotong.

## 4. Worker, keamanan, dan lifecycle
- Windows/EnvKit: Redis queue `render`, Laravel `queue:work redis --queue=render --sleep=1 --tries=2`; Playwright Node process terpisah, concurrency 1 awal, browser re-use terbatas, timeout per slide dan cleanup temp.
- Node Playwright/Chromium harus di-pin ke lockfile; jangan memberi browser akses bebas ke URL tidak dikenal. Asset sumber melalui proxy/media loader terkontrol dengan SSRF, MIME, byte limit.
- Output ke `storage/app/private/renders/{project}/{revision}/master/slide-01.jpg` ... `slide-05.jpg`; derivative ke `variants/{profile}/`. Tidak meletakkan draft mentah langsung di `storage/app/public`.
- Posting URL provider dibuat secara terbatas dari file yang telah disetujui, dengan durasi sesuai kebutuhan fetch API; domain dan autentikasi asset diperiksa per provider. Untuk TikTok mungkin memerlukan domain terverifikasi.
- Render metadata: width, height, format, size_bytes, sha256, renderer_version, template_revision, content_revision, brand_revision, `rendered_at`.

## 5. Acceptance tests (AC-RENDER-01–12)
Master JPG lima file, masing-masing 1080x1920 benar; content verified; derivative IG 1080x1350 menampilkan semua informasi; preview/render konsisten; modifikasi memaksa stale dan reapproval; temp cleanup; file private; license; 1 worker concurrency; deterministic fixture; font/emoji/Indonesian di-check; metadata/source ID per asset. Detail test cases berada `11_TEST_PLAN.md`.



**Catatan v6.2:** penambahan 3 agent dan skill tidak mengubah gate OAuth G2, credentials backend-only, Redis sejak P1, no Horizon pada Windows, atau kontrak renderer master 9:16. Detail pipeline pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`.
