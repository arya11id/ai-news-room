> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# HTTPS OAuth Callback pada Windows EnvKit — Release Gate G0

**Tujuan:** sebelum mengembangkan OAuth Instagram/Threads/Facebook Pages/TikTok, tersedia URL callback **HTTPS publik tetap** yang benar-benar diterima oleh dashboard developer tiap provider, namun seluruh admin UI/EnvKit dan token tetap privat.

## 1. Keputusan domain dan alternatif
1. **Rekomendasi:** gunakan subdomain development yang Anda kuasai, misalnya `https://dev-oauth.example.com` (contoh; ganti domain aktual). Arahkan melalui fitur **EnvKit Share: your own domain** atau reverse proxy/tunnel HTTPS tetap yang disediakan secara aman, *bukan* quick tunnel yang URL-nya berubah. URL dapat diarahkan ke aplikasi Laravel local pada Windows. Akses login dashboard tetap dibatasi sesuai kebijakan.
2. **Alternatif jika custom domain belum ada:** host callback HTTPS pada domain dev publik/staging yang stabil dan meneruskan hasil OAuth ke aplikasi development melalui mekanisme backend-server yang aman; tidak meneruskan authorization code ke browser secara terbuka.
3. `https://ai-newsroom.test` hanya lokal; jangan diasumsikan dapat diakses provider. Provider boleh memiliki aturan redirect khusus; validasi actual di console developer.

## 2. Contoh path callback (harus exact match)
| Provider | Redirect URI contoh | Keterangan |
|---|---|---|
| Instagram | `https://dev-oauth.example.com/oauth/instagram/callback` | Gunakan jalur login Meta/IG yang disetujui; permission sesuai jalur |
| Threads | `https://dev-oauth.example.com/oauth/threads/callback` | Threads App ID/Secret tersendiri jika diwajibkan |
| Facebook Pages | `https://dev-oauth.example.com/oauth/facebook/callback` | Consent user lalu Page picker |
| TikTok | `https://dev-oauth.example.com/oauth/tiktok/callback` | Login Kit, PKCE saat diperlukan |

Callback menggunakan HTTPS valid untuk provider publik. Domain contoh jangan dimasukkan apa adanya ke production `.env`.

## 3. Checklist P0 (ditutup sebelum G1/P1 dimulai)
- [ ] Pilih domain **tetap**, simpan DNS/TLS ownership; HTTPS dari jaringan eksternal menunjukkan sertifikat valid dan hostname cocok.
- [ ] Pastikan EnvKit FrankenPHP merutekan callback ke Laravel, tanpa expose `/.env`, `/_debugbar`, admin EnvKit, Redis/PostgreSQL/Horizon, log, storage private.
- [ ] Tambahkan `APP_URL` domain yang sesuai kebutuhan; pertahankan local `.test` untuk UI jika perlu dan konfigurasi `SOCIAL_OAUTH_PUBLIC_BASE_URL` terpisah agar stateful-cookie/session tidak rusak. Perhatikan trust proxy, Secure/SameSite cookies dan callback host.
- [ ] Registrasikan **exact** URL callback pada masing-masing console Meta/TikTok, uji batas path/trailing slash/query.
- [ ] Test webhook/callback palsu tanpa code nyata terlebih dahulu: invalid state → 400, tidak membuat akun, event sanitasi. Callback `GET` tanpa parameter tidak menampilkan secret.
- [ ] Gunakan encrypted state store di DB/Redis dengan token hanya hash, TTL 5–10 menit, once-only atomic consume, bind ke `user_id`, provider, return destination; PKCE secret tidak pernah di log.
- [ ] Uji real OAuth dengan test account yang punya izin, verify provider `state`, token exchange server-to-server, simpan encrypted token, redirect ke UI selesai (hindari menampilkan auth code di URL akhir).
- [ ] Simpan hasil reviewer: waktu test, identitas akun uji yang disamarkan, platform, HTTP code, screenshot consent tanpa token, App Review/scope status.

## 4. Template environment (jangan isi kredensial di repo)
```dotenv
APP_URL=https://ai-newsroom.test
SOCIAL_OAUTH_PUBLIC_BASE_URL=https://dev-oauth.example.com
SOCIAL_OAUTH_ALLOWED_CALLBACK_HOSTS=dev-oauth.example.com
SESSION_SECURE_COOKIE=true
```
Domain fixed publik bisa menyebabkan sesi `.test` dan callback berbeda host; **jangan** mengandalkan cookie lintas-site/domain tanpa perancangan. Pertahankan state dan PKCE pada server storage, lalu gunakan bridge return dengan signed nonce/token sekali pakai sesuai batas browser. Codex wajib menguji alurnya pada browser sesungguhnya sebelum menutup G0/G2.

## 5. Tes kegagalan
TLS invalid, domain berubah, redirect mismatch, state replay, PKCE mismatch, callback setelah TTL, dua callback paralel, cancellation, port lokal mati, tunnel putus, provider app still dev/review. G0 lulus setelah endpoint stabil/TLS, mock callback, provider console URI acceptance diverifikasi (riil login pada G2).



**Catatan v6.2:** penambahan 3 agent dan skill tidak mengubah gate OAuth G2, credentials backend-only, Redis sejak P1, no Horizon pada Windows, atau kontrak renderer master 9:16. Detail pipeline pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`.
