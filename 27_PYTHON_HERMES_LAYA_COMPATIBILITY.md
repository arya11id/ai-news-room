> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# Python Hermes + Laya — Compatibility Gate (Windows Dev, 17 Des 2026)

## Keputusan pengguna dan temuan verifikasi
Pengguna meminta **Python 3.12 untuk Hermes dan Laya**. Keputusan ini diterapkan **penuh untuk Laya**. Untuk Hermes, rilis resmi terbaru pada Desember 2026 dapat menggunakan **Python 3.14** (installer menyiapkan runtime sendiri), sehingga Python 3.12 tidak boleh dinyatakan otomatis kompatibel dengan versi terbaru. Rilis 2026 yang lebih lama pernah mendukung 3.12, tetapi memilih versi lama tanpa audit keamanan juga tidak otomatis aman.

**Aturan wajib:** pilih salah satu hasil kompatibilitas berikut, dan catat versi tepat, sumber resmi, hash/lock, serta bukti smoke test:

| Pilihan | Aturan implementasi |
|---|---|
| A — Hermes pada Python 3.12 | **Hanya** jika versi Hermes yang dipin secara resmi mendukung 3.12, dependency resolution lulus, masalah keamanan versi tersebut diterima, dan smoke test berhasil. Tidak boleh memodifikasi dependency secara paksa. |
| B — Hermes versi terbaru memakai Python yang didukung (contoh 3.14) | **Preferensi teknis jika A tidak layak**, tetapi perlu persetujuan product owner atas pengecualian. Laya tetap 3.12. |
| C — Hermes remote supported host | Jika native Windows/runtime bermasalah, gunakan instalasi resmi terisolasi pada OS didukung, diakses dari Laravel adapter internal secara aman setelah disetujui. Jangan berasumsi WSL/Docker wajib. |

## Laya 3.12 pada Windows
1. Gunakan Python `3.12.x` (pin patch yang tersedia dan masih mendapat security fixes), venv proyek `D:\ai-services\laya\.venv` (contoh); jangan mengubah Python EnvKit/OS default.
2. `py -3.12 -m venv .venv`, aktifkan `.venv\Scripts\python.exe`; catat versi `python --version`.
3. Instal versi Laya yang diuji (pin commit/release), persyaratan PyTorch dan Transformers sesuai Windows CPU/GPU sebenarnya. Hindari instalasi GPU dependencies tanpa kebutuhan.
4. Expose via FastAPI bound `127.0.0.1`, authentication/token internal dan timeout; tes `/health`, klasifikasi sample, timeout/review fallback dan memory consumption; rahasia di `.env` lokal.

## Hermes compatibility & smoke test
1. Periksa `pyproject.toml`/official installation docs **pada commit yang dipilih** dan runtime package manager/installer; jangan hanya membaca `requires-python` lama yang mungkin tidak mewakili runtime terbaru.
2. Simpan `hermes --version`, interpreter version actual Hermes process, `pip/uv` resolution, tool-availability check dan satu dummy run via Hermes HTTP API → 9Router (provider sandbox atau test provider terotorisasi).
3. Test ke-8 role menggunakan role config, Brain snapshot, tool allowlist dan JSON schema. Tidak ada kredensial sosial yang diberikan ke Hermes.
4. Jika Python3.12 gagal: **stop with explicit blocker**, jangan gunakan `--ignore-requires-python` atau patch source sembarangan. Ajukan opsi B/C kepada pemilik proyek.

## Dokumen resmi terkait
- https://github.com/NousResearch/hermes-agent
- https://github.com/NousResearch/hermes-agent/blob/main/pyproject.toml
- https://github.com/NandhaKishorM/laya

**Penerimaan G4:** Laya 3.12 validated; Hermes compatibility choice approved, model routing and agent smoke tests pass; tidak mengklaim semua agent siap hanya karena package berhasil diinstal.


## Skill runtime distinction v6.2

`last30days` skill explicitly requires Python >=3.12 in its own runtime; this **does not prove Hermes core supports 3.12**. Run scripts through separately approved Python 3.12 interpreter if Hermes runtime uses different Python per official dependency. Instagram-origin Python helpers require individual source/dependency review on Windows; no blanket assumption every script runs with same interpreter. Humanizer ID runtime follows actual skill package adapter; no unverified Python package claims. See `30_EXTERNAL_SKILLS_INTEGRATION.md`.

