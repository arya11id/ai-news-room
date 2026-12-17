> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# Social Connector Architecture — OAuth Multi-Account (F01)

**Status:** Technical target design, pending developer-app setup dan platform review.  
**Owner implementasi:** Laravel backend + React UI.  
**Kaitan:** F01, F04, F07, F09, F10, F14, F18.

## 1. Tujuan dan pengalaman pengguna

Satu pengguna dashboard menekan **Hubungkan** pada salah satu platform, diarahkan ke layar persetujuan resmi, kembali ke callback HTTPS aplikasi, lalu melihat akun berhasil dihubungkan. Satu instalasi mendukung banyak akun pada platform sama. **Jangan meminta password sosial media atau menerima access token via browser form.**

- Instagram: setiap Instagram Professional account menjadi satu koneksi. Pilih Instagram Login atau Facebook Login sesuai Meta App dan scope; kedua jalur tidak boleh mencampur token maupun permission.
- Threads: tiap akun Threads memiliki Threads OAuth, ID, token, status, dan refresh sendiri; gunakan Threads-specific credentials dari dashboard.
- Facebook Pages: satu Facebook user login bisa mengembalikan banyak Pages lewat `/me/accounts`; tampilkan **pemilih Page** dan buat koneksi terpisah per Page. Akun Facebook pribadi bukan tujuan publishing.
- TikTok: tiap OAuth account diidentifikasi memakai `open_id`; publishing foto bergantung pada izin, app audit, verified domain, dan kemampuan API; aplikasi privat/internal mungkin **tidak memenuhi kriteria App Review TikTok untuk posting produksi**.

## 2. Context diagram

```mermaid
flowchart LR
 UI[React / Inertia: Social Account Manager] --> L[Laravel 13 OAuth Controller]
 L --> S[OAuthSessionStore: state / PKCE / TTL]
 L --> P[Provider Adapter Registry]
 P --> IG[Instagram OAuth + Graph API]
 P --> TH[Threads OAuth + API]
 P --> FB[Facebook Login + Pages API]
 P --> TK[TikTok Login Kit + Content API]
 P --> DB[(PostgreSQL / Encrypted Tokens)]
 L --> UI
 DB --> PJ[Laravel Publish Worker: later phase]
 PJ --> P
```

## 3. Komponen Laravel yang wajib dipisahkan

```text
app/Domain/Social/
  Contracts/SocialOAuthProvider.php
  Contracts/SocialPublisher.php
  Contracts/SocialInsightsProvider.php
  Enums/SocialPlatform.php
  Enums/ConnectionStatus.php
  Services/SocialOAuthManager.php
  Services/OAuthSessionService.php
  Services/SocialAccountService.php
  Services/TokenLifecycleService.php
  Providers/Instagram/InstagramOAuthProvider.php
  Providers/Threads/ThreadsOAuthProvider.php
  Providers/FacebookPages/FacebookPagesOAuthProvider.php
  Providers/TikTok/TikTokOAuthProvider.php
  Jobs/VerifyConnectionJob.php
  Jobs/RefreshTokenJob.php
  Jobs/RevokeConnectionJob.php
```

Akun `connected` berarti kredensial dasar diverifikasi; `can_publish` merupakan **capability terpisah**. Scope, app approval, media capability, asset tasks, expiry, dan hasil verification menentukan flag fitur aktual. Jangan menganggap `connected` = `publishable`.

## 4. State machine

```text
not_connected -> oauth_pending -> selecting_assets [Facebook Pages only]
                              -> connected_limited | connected_ready
connected_limited -> connected_ready [izin diverifikasi]
connected_ready -> refresh_due -> connected_ready
connected_* -> expired | revoked | degraded | disconnected
expired | revoked | degraded -> oauth_pending [reconnect]
```

Koneksi hanya menjadi `connected_ready` setelah scope aktual terbaca dan capability posting terbukti/diizinkan; jangan melakukan test publish live tanpa persetujuan eksplisit. Bila belum diuji, gunakan `connected_limited` dengan status `publish_capability=unknown`.

## 5. Security model

- OAuth `state`: CSPRNG, binding ke authenticated user+session, TTL ~10 menit, one-time, atomic consume; validasi provider+redirect sebelum token exchange.
- Gunakan PKCE pada provider yang mensyaratkannya (mis. TikTok); simpan verifier sisi server. Jangan mengaktifkan PKCE palsu di provider yang belum mendukung.
- Callback HTTPS absolute redirect URI harus persis sama dengan konfigurasi developer app; token exchange dilakukan server-to-server.
- Enkripsi access/refresh/Page tokens serta secret menggunakan enkripsi authenticated Laravel; `TEXT` ciphertext, secret disimpan di environment/secret manager, bukan Git.
- Jangan kirim token ke props Inertia, JS browser, Hermes, Laya, 9Router, log, exception, events, atau queue payload.
- Validasi TLS, batasi outbound host provider, rate-limit connect/callback, cegah account takeover dan CSRF; log event metadata tanpa secret.
- Token refresh di-lock per akun; gunakan token rotation atomik dengan transaksi; gagal refresh tidak menimpa token valid.
- Disconnect memblokir job posting per akun, menghapus token lokal, mencatat audit, dan memberi informasi mengenai revoke grant pada platform bila revoke API tidak tersedia.
- Audit user yang menghubungkan, mengganti grant, menghapus koneksi, mengubah akun tujuan; gunakan policy `social.connect`, `social.view`, `social.disconnect` dan `social.publish` terpisah.

## 6. Database target (rincian di 04_DATABASE_ERD.md)

**social_provider_apps** — `id`, `platform`, `auth_flow`, `app_alias`, `config_reference`, `status`, `created_at`; **tidak** menyimpan app secret plaintext.

**social_oauth_sessions** — `id/uuid`, `user_id`, `platform`, `state_hash`, `pkce_verifier_encrypted` nullable, `return_to`, `expires_at`, `consumed_at`, `error_code`; hapus expired secara berkala.

**social_auth_grants** — `id`, `provider_app_id`, `platform`, `grant_subject_id`, `owner_user_id`, `encrypted_user_access_token` nullable, `encrypted_refresh_token` nullable, `scopes`, `expires_at`, `refresh_expires_at`, `status`, `metadata_json`. Berguna untuk Facebook multi-Page, saat user grant dan Page token berbeda.

**social_accounts** — `id`, `provider_app_id`, `social_auth_grant_id` nullable, `platform`, `platform_account_id`, `username`, `display_name`, `avatar_url` nullable, `encrypted_access_token` nullable, `scopes_json`, `token_expires_at`, `connection_status`, `last_verified_at`, `capabilities_json`, `connected_by`, `disconnected_at`; unique `(provider_app_id, platform, platform_account_id)` dengan strategi untuk soft-deleted reconnect.

**social_connection_events** — `id`, `social_account_id` nullable, `oauth_session_id` nullable, `actor_id`, `event_type`, `provider_error_code` nullable, `safe_message`, `created_at`.

**social_provider_capability_checks** — hasil check per akun/per permission/per platform, termasuk status unknown/allowed/denied, timestamp, alasan dan source API.

**publish_targets** (dibangun saat fase publishing): satu konten ke banyak social_accounts, status per target, idempotency key per `(content_revision, social_account, operation)`.

Gunakan `social_accounts.id` sebagai FK internal di seluruh modul. Jangan menjadikan `username` atau nama Page sebagai key utama (bisa berubah).

## 7. Kontrak REST (rincian di 05_API_CONTRACTS.md)

- `GET /api/social/accounts` daftar akun, status, capabilities tanpa token.
- `GET /api/social/providers` daftar provider, status konfigurasi, capability tersedia.
- `POST /api/social/{platform}/connect` menghasilkan redirect URL melalui response yang aman, atau redirect HTTP langsung.
- `GET /integrations/{platform}/callback` callback *terdaftar persis* pada provider, memvalidasi state dan menukar code.
- `GET /api/social/oauth-sessions/{id}` status sementara, tanpa token.
- `GET /api/social/facebook-pages/pending-selection/{sessionId}` daftar Pages yang terotorisasi, TTL singkat.
- `POST /api/social/facebook-pages/selection` IDs Page yang dipilih; jangan menerima Page token dari browser.
- `POST /api/social/accounts/{id}/verify` verifikasi koneksi dan scope.
- `POST /api/social/accounts/{id}/reconnect` mulai OAuth ulang, tidak langsung memutasi token.
- `DELETE /api/social/accounts/{id}` putuskan koneksi.

Server menerima `platform` hanya dari enum allowlist (`instagram`, `threads`, `facebook_page`, `tiktok`), bukan class name/URL dari input klien.

## 8. Lifecycle per provider

| Provider | Grant / token | Catatan |
|---|---|---|
| Instagram Login | IG authorization code → token (exchange/long-lived sesuai docs) | Akun professional; izin basic/content publish; flow FB login berbeda |
| Threads | Threads token, long-lived dan grant validity | Dua masa berlaku dapat berbeda; reconnect bila refresh tidak cukup |
| Facebook Pages | Facebook User Token → list Page + Page Token | Page tasks, selected asset, granular permission; Page Token bukan User Token |
| TikTok | Code + PKCE → access/refresh tokens | Refresh rotation dan `open_id`; photo publishing membutuhkan izin/syarat khusus |

**Jangan meng-hardcode TTL token berdasarkan tabel ini:** gunakan expiry yang dikembalikan provider dan strategi per provider. Review perubahan dokumentasi resmi sebelum deployment.

## 9. App Review & risk register

- Meta: Standard Access atau test/developer assets dapat digunakan untuk pengujian terbatas; koneksi akun di luar aset yang diizinkan bisa membutuhkan Advanced Access/App Review/Business Verification sesuai use case dan izin.
- Facebook Pages: uji apakah user punya `tasks`/izin posting pada tiap Page meskipun Page muncul di `/me/accounts`.
- TikTok: akun uji tidak menjadi jaminan lolos audit penggunaan internal; tandai `production_publish=blocked` sampai audit/approval nyata.
- Tidak boleh mengaku sudah approved; simpan bukti permission, hasil verification, dan audit status secara terpisah.
- Siapkan privacy policy URL, data-deletion instructions/callback, screencast connect/publish, App domain, Terms bila diminta, reviewer account dan dokumen hak penggunaan konten.

## 10. Integrasi modul lain

- **F01:** dashboard multi-account, hubungkan ulang, status izin.
- **F04:** role-based connect/disconnect, akun target visible per permission.
- **F07:** checkbox *per connected+publishable account*; approval dan stale render tetap berlaku.
- **F09:** setiap tujuan posting menjadi entri kalender tersendiri.
- **F10:** analytics per akun, hanya jika insight permission tersedia.
- **F14:** quality gate mencegah publish saat evidence/media atau token tidak sesuai.
- **F18:** pemantauan token yang akan kedaluwarsa, invalid grants, dan failure API.

## 11. Referensi provider terpisah

- [Instagram](integrations/social/INSTAGRAM_OAUTH.md)
- [Threads](integrations/social/THREADS_OAUTH.md)
- [Facebook Pages](integrations/social/FACEBOOK_PAGES_OAUTH.md)
- [TikTok](integrations/social/TIKTOK_OAUTH.md)

Dokumen provider dipertahankan dari rancangan sebelumnya; endpoint/permission/retention baru tidak boleh diperlakukan otomatis final tanpa verifikasi platform saat integrasi.


## v6 OAuth development runtime

Callbacks are served by FrankenPHP through EnvKit; `*.test` alone does not guarantee provider acceptance. Each provider's approved HTTPS callback URL must match exact configured URL. Per-account token ciphertext is stored in PostgreSQL, with refresh locking via Redis. No OAuth token passes to React, Hermes or Horizon dashboard.

## G0/G2 fixed callback requirement v6.1
Callback base HTTPS harus diputuskan dan didaftarkan sebelum P2. Semua provider punya exact redirect URI, state session terikat pengguna dan PKCE bila perlu; token per akun tidak boleh masuk React. Status OAuth login berbeda dari publish/insights approval. Lihat `25_HTTPS_OAUTH_WINDOWS.md` untuk langkah Windows EnvKit.



**Catatan v6.2:** penambahan 3 agent dan skill tidak mengubah gate OAuth G2, credentials backend-only, Redis sejak P1, no Horizon pada Windows, atau kontrak renderer master 9:16. Detail pipeline pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`.
