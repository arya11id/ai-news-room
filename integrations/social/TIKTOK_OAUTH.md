> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 5 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# AI Newsroom — TikTok OAuth Multi-Account Technical Design

**Versi:** 1.0  
**Tanggal:** 15 Desember 2026  
**Status:** RANCANGAN / belum terpasang dan belum diaudit oleh TikTok  
**Target:** Laravel 13, PHP 8.5, React + Inertia, Tailwind CSS, PostgreSQL, Queue, Ubuntu VPS tanpa Docker.  
**Terkait:** Instagram OAuth, Threads OAuth, Facebook Pages OAuth, Social Account Manager, Review Queue, Publishing Queue, Kalender, Analytics.

> **Peringatan kebijakan yang memengaruhi kelayakan produk:** TikTok App Review Guidelines menyatakan app tidak boleh hanya untuk penggunaan private/personal. Content Sharing Guidelines secara eksplisit menyatakan utilitas hanya untuk mengunggah ke akun sendiri/tim bukan intended use yang dapat diterima. Integrasi prototipe tetap dapat dibangun dan diuji pada sandbox/akun sendiri, tetapi persetujuan produksi dan posting publik **tidak boleh dijanjikan** untuk proyek internal pribadi. Evaluasi kelayakan dengan TikTok sebelum menjadikan autoposting sebagai syarat MVP.

## 1. Tujuan dan batasan

- Satu AI Newsroom dapat menghubungkan banyak akun TikTok; akun A dan akun B memiliki `open_id`, grant, token, status, dan job publikasi masing-masing.
- Pengguna mengklik **Hubungkan TikTok** → TikTok OAuth Consent → callback Laravel → akun muncul di Social Account Manager.
- Tidak menyimpan password TikTok. Hermes/9Router/Laya tidak pernah menerima access token atau refresh token TikTok.
- Dukungan dua mode: **Direct Post** dan **Upload as Draft** jika masing-masing scope dan status app mengizinkan.
- Target AI Newsroom adalah 5 slide JPG; di TikTok ini termasuk **photo posts**, bukan video, menggunakan Content Posting API photo endpoint.
- Jangan menyamakan **berhasil menginisiasi posting** dengan **sudah dipublikasikan**. Pantau status berdasarkan `publish_id`.

## 2. Sumber resmi yang diverifikasi

1. Login Kit Web: https://developers.tiktok.com/docs/en/login-kit-web
2. Token management (updated Nov 30, 2026): https://developers.tiktok.com/docs/en/oauth-user-access-token-management/
3. Token exchange: https://developers.tiktok.com/docs/en/oauth-get-a-user-access-token
4. Refresh token: https://developers.tiktok.com/docs/en/oauth-refresh-a-user-access-token
5. Scope reference: https://developers.tiktok.com/docs/en/tiktok-api-scopes
6. Photo Post: https://developers.tiktok.com/docs/en/content-posting-api-reference-photo-post
7. Content Posting Overview: https://developers.tiktok.com/docs/en/content-posting-api-overview
8. Content Sharing Guidelines: https://developers.tiktok.com/docs/en/content-sharing-guidelines
9. App Review Guidelines: https://developers.tiktok.com/docs/en/app-review-guidelines
10. Register App: https://developers.tiktok.com/docs/en/getting-started-create-an-app

Seluruh endpoint, scope, dan policy harus diverifikasi ulang di Developer Portal saat implementasi, karena approval dan produk yang diaktifkan berbeda per app.

## 3. Developer App setup

1. Daftar/masuk ke https://developers.tiktok.com/ lalu **Manage apps → Connect an app** (nama UI mengikuti portal saat itu).
2. Buat app dengan identitas **AI Newsroom**, ikon yang sesuai, deskripsi, dan situs web publik yang berfungsi.
3. Aktifkan **Login Kit for Web**. Tambahkan *Redirect URI* HTTPS yang stabil, misalnya `https://newsroom.example.com/oauth/tiktok/callback`.
4. Aktifkan **Content Posting API** dan mintakan scope yang relevan, secara terpisah dari login dasar.
5. Siapkan **Website URL**, Privacy Policy, Terms of Service, Data Deletion/Disconnect process, dan kontak support yang dapat diakses tanpa login.
6. Simpan **Client Key** dan **Client Secret** ke server secrets; jangan masukkan dalam source code atau variabel `VITE_*`.
7. Verifikasi domain atau URL prefix HTTPS tempat file JPG final dapat diunduh oleh TikTok (mis. `https://media.example.com/tiktok/`). Domain ini berbeda fungsi dari OAuth Redirect URI.
8. Siapkan Sandbox dan akun penguji untuk demonstrasi OAuth dan proses posting sebelum mengajukan App Review.
9. **Jangan** mengaktifkan publish publik sampai izin app/Content Posting audit benar-benar memenuhi persyaratan.

**Catatan Redirect URI:** harus HTTPS, statis, terdaftar dan cocok persis; tidak boleh menyimpan parameter dinamis atau token di redirect URI. Gunakan `state` untuk konteks request.

## 4. Scope minimum dan scope opsional

| Scope | Penggunaan di AI Newsroom | Kapan diminta |
|---|---|---|
| `user.info.basic` | Menampilkan identitas dasar, display name dan avatar akun | Saat Hubungkan |
| `video.publish` | Direct Post foto/carousel atau video | Saat fitur Direct Post diaktifkan dan app disetujui |
| `video.upload` | Mengirim foto/video sebagai draft ke TikTok | Saat fitur Upload Draft dibutuhkan |
| `video.list` | Membaca daftar video publik akun, bila diperlukan | Fase analytics/media, opsional |
| `user.info.stats` | Statistik profil yang tersedia, jika izin diberikan | Fase analytics, opsional |

**Penting:** foto juga memakai scope bernama `video.publish`/`video.upload`. Tidak ada asumsi bahwa login dasar sudah memberi hak publish. Grant aktual dari callback/token response adalah sumber kebenaran; tombol Direct Post dinonaktifkan jika scope tidak tersedia.

## 5. OAuth Web flow

```mermaid
sequenceDiagram
    participant U as Browser / React
    participant L as Laravel OAuth Controller
    participant T as TikTok Authorization
    participant P as PostgreSQL
    U->>L: GET /settings/social/tiktok/connect
    L->>P: Simpan hash state + user ID + expiry + nonce
    L-->>U: Redirect authorize TikTok (client_key, scopes, state)
    U->>T: Login + Consent
    T-->>L: GET /oauth/tiktok/callback?code=...&state=...
    L->>P: Validasi state sekali pakai + user/session binding
    L->>T: POST /v2/oauth/token/ (authorization_code)
    T-->>L: access_token, refresh_token, open_id, scope, expiry
    L->>T: GET /v2/user/info/ (scope user.info.basic)
    L->>P: Upsert akun + token terenkripsi + audit
    L-->>U: Redirect dashboard tanpa code/token pada URL
```

### Authorization URL

`https://www.tiktok.com/v2/auth/authorize/`

Parameter minimum: `client_key`, `response_type=code`, `scope` (comma-separated, URL encoded), `redirect_uri` (exact registered URI), `state` (cryptographically random). Untuk **web server-side OAuth**, docs TikTok tidak mewajibkan `code_verifier`; PKCE khusus mobile/desktop dalam referensi token. Jangan memasukkan parameter PKCE tanpa memeriksa spesifikasi flow web yang berlaku.

### Token exchange dan refresh

`POST https://open.tiktokapis.com/v2/oauth/token/` dengan `application/x-www-form-urlencoded`.

- Exchange: `client_key`, `client_secret`, `code`, `grant_type=authorization_code`, `redirect_uri`.
- Refresh: `client_key`, `client_secret`, `grant_type=refresh_token`, `refresh_token`.
- Lifetime menurut dokumentasi 30 Nov 2026: access token ~**2 jam**, refresh token ~**180 hari**; **selalu** gunakan `expires_in` dan `refresh_expires_in` dari response.
- Refresh token **berotasi pada setiap refresh**, sehingga token baru wajib menggantikan token lama **secara atomik**. Jangan menjalankan dua refresh bersamaan untuk satu akun.
- Saat disconnect, revoke token memakai endpoint resmi dan hapus/anonimkan token tersimpan; simpan audit tanpa secrets.

## 6. Skema database PostgreSQL (desain migrasi)

### `social_accounts` (dipakai bersama konektor lain)

| Kolom | Tipe contoh | Catatan |
|---|---|---|
| `id` | UUID PK | ID internal |
| `platform` | varchar | `tiktok` |
| `provider_app_id` | varchar | identifier TikTok app/client key non-secret |
| `platform_user_id` | varchar | TikTok `open_id`; jangan identifikasi lewat username |
| `display_name`, `username`, `avatar_url` | varchar nullable | Profil yang diizinkan |
| `access_token` | text nullable | encrypted Eloquent cast |
| `refresh_token` | text nullable | encrypted Eloquent cast |
| `access_token_expires_at` | timestamptz nullable | UTC |
| `refresh_token_expires_at` | timestamptz nullable | UTC |
| `granted_scopes` | jsonb | Array scope aktual |
| `connection_status` | varchar | connected, reconnect_required, revoked, error |
| `last_verified_at`, `last_refreshed_at` | timestamptz nullable | Health |
| `created_by_user_id` | FK users | Siapa menghubungkan |
| `created_at`, `updated_at` | timestamps | Audit metadata |

- Unique: `(platform, provider_app_id, platform_user_id)`; satu akun TikTok yang diotorisasi ulang diperbarui, **tidak** ditambahkan duplikat.
- Untuk satu instalasi pribadi dengan tim, role menentukan siapa boleh mengakses dan mempublikasikan; jika suatu hari multi-tenant ditambahkan, uniqueness harus memasukkan tenant/workspace ID.
- Tipe token `TEXT` wajib cukup untuk ciphertext. Eloquent `$casts = ['access_token' => 'encrypted', 'refresh_token' => 'encrypted', 'granted_scopes' => 'array']`.
- Saat mengirim API response ke React, gunakan DTO/Resource whitelist, **jangan serialisasi model mentah**. `$hidden` untuk token sebagai lapisan tambahan.

### `oauth_transactions`

`id`, `platform`, `initiated_by_user_id`, `state_hash`, `session_binding_hash`, `requested_scopes`, `redirect_uri`, `expires_at`, `consumed_at`, `created_at`; index `state_hash` unique; TTL contoh 10 menit. Simpan **hash state**, bukan raw state, dan konsumsi atomik tepat sekali. Jaga session binding pada callback.

### `social_oauth_events`

`id`, `actor_id`, `social_account_id`, `event_type`, `provider_error_code`, `request_id`, `occurred_at`; jangan simpan token/auth code/secret atau raw respons sensitif.

### `publish_targets` / `publish_attempts`

Setiap tujuan TikTok memiliki status sendiri, `publish_id`, `revision_id`, mode `direct_post|upload_draft`, `privacy_level`, retry metadata, dan status polling. `publish_id` bukan bukti posting telah selesai.

## 7. Laravel 13 environment dan routes

```dotenv
TIKTOK_CLIENT_KEY=...
TIKTOK_CLIENT_SECRET=...
TIKTOK_REDIRECT_URI=https://newsroom.example.com/oauth/tiktok/callback
TIKTOK_API_BASE=https://open.tiktokapis.com
TIKTOK_AUTH_URL=https://www.tiktok.com/v2/auth/authorize/
```

`config/services.php`:

```php
 'tiktok' => [
     'client_key' => env('TIKTOK_CLIENT_KEY'),
     'client_secret' => env('TIKTOK_CLIENT_SECRET'),
     'redirect_uri' => env('TIKTOK_REDIRECT_URI'),
     'api_base' => env('TIKTOK_API_BASE', 'https://open.tiktokapis.com'),
 ],
```

Contoh rute pada `routes/web.php`:

```php
Route::middleware(['auth', 'verified', 'can:manage-social-accounts'])
    ->get('/settings/social/tiktok/connect', [TikTokOAuthController::class, 'start'])
    ->name('social.tiktok.connect');

// Callback tidak bergantung pada can:manage-social-accounts di awal request,
// tetapi wajib memverifikasi transaksi OAuth, owner, serta session binding.
Route::get('/oauth/tiktok/callback', [TikTokOAuthController::class, 'callback'])
    ->middleware('web')
    ->name('social.tiktok.callback');

Route::middleware(['auth', 'can:manage-social-accounts'])
    ->delete('/settings/social/tiktok/{account}', [TikTokOAuthController::class, 'disconnect']);
```

**Laravel route group `web` dipakai secara normal di `routes/web.php`; hindari memasang middleware duplikat jika route group sudah membungkusnya.** Tindakan disconnect harus memakai CSRF protection dan konfirmasi.

## 8. Skeleton service OAuth (contoh, bukan produksi siap jalan)

```php
namespace App\Services\Social\TikTok;

use Illuminate\Support\Facades\Http;

final class TikTokApiClient
{
    public function exchangeCode(string $code): array
    {
        return Http::asForm()->acceptJson()
            ->timeout(15)
            ->post('https://open.tiktokapis.com/v2/oauth/token/', [
                'client_key' => config('services.tiktok.client_key'),
                'client_secret' => config('services.tiktok.client_secret'),
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => config('services.tiktok.redirect_uri'),
            ])->throw()->json();
    }

    public function refresh(string $refreshToken): array
    {
        return Http::asForm()->acceptJson()
            ->timeout(15)
            ->post('https://open.tiktokapis.com/v2/oauth/token/', [
                'client_key' => config('services.tiktok.client_key'),
                'client_secret' => config('services.tiktok.client_secret'),
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken,
            ])->throw()->json();
    }

    public function userInfo(string $accessToken): array
    {
        return Http::withToken($accessToken)->acceptJson()
            ->timeout(15)
            ->get('https://open.tiktokapis.com/v2/user/info/', [
                'fields' => 'open_id,display_name,avatar_url',
            ])->throw()->json();
    }
}
```

### Handler `start` — pseudo-algorithm

1. Require auth + permission `manage-social-accounts`.
2. Generate `state = bin2hex(random_bytes(32))`.
3. Persist hashed state + initiated user id + session binding + requested scope + expiry; session cookie `Secure`, `HttpOnly`, `SameSite=Lax` where applicable.
4. URL-encode params with `http_build_query(..., '', '&', PHP_QUERY_RFC3986)`.
5. Redirect user to TikTok authorize URL.

### Handler `callback` — pseudo-algorithm

1. If TikTok returns `error`, show recoverable error, consume or expire matching transaction.
2. Validate `state` cryptographically and atomically mark transaction as consumed; must not be expired/replayed; verify expected session/user binding.
3. Validate `code` presence; exchange on Laravel server using exact redirect URI.
4. Validate API response shape, non-empty `open_id`, access token, refresh token, and expiry values. TikTok APIs may return HTTP 200 with application-level errors: inspect provider error fields too.
5. Verify `scope` contains required profile permission. Fetch user info (if scope supports).
6. Upsert by `(platform, provider_app_id, open_id)`; encrypt both tokens, save returned current refresh token and expirations; write sanitized audit.
7. Redirect to Social Account Manager with a flash success message only (no token/code in URL or logs).

### Refresh job (must serialize per account)

- Dispatch refresh in advance, e.g. 15–30 minutes prior to access-token expiry; exact margin configurable.
- Acquire Redis/cache distributed lock *per account* before refresh; use account-level version/compare-and-swap or other atomic replacement to prevent concurrent refresh workers overwriting new tokens.
- Save **both** new access and refresh tokens, new expiry fields, and `last_refreshed_at` in a single database transaction.
- Handle provider timeout carefully: since refresh tokens rotate, uncertain network outcomes may require reconnect instead of blind repeated attempts.
- `invalid_grant`/revoked scopes → `reconnect_required`; no infinite retries.
- Do not log full request body, Authorization header, or provider response containing tokens.

## 9. TikTok photo carousel publishing: beda dari Instagram

Endpoint: `POST https://open.tiktokapis.com/v2/post/publish/content/init/`.

For Direct Post (jika app/scope diizinkan):
- `media_type: PHOTO`, `post_mode: DIRECT_POST`.
- Scope `video.publish`.
- **Sebelum post, query Creator Info** dan tampilkan nickname, pilihan privacy yang benar-benar tersedia, toggle interaksi, preview konten. User harus memilih privacy sendiri, tanpa default, dan memiliki kontrol eksplisit atas konten yang dikirim.
- `source_info.source: PULL_FROM_URL` dengan `photo_images` array berisi URL HTTPS file JPG final yang dapat diakses TikTok dari domain/URL prefix terverifikasi; `photo_cover_index` berbasis 0.
- TikTok photo endpoint mengizinkan maksimal **35 foto** pada API; desain AI Newsroom default **5 slide**.
- `post_info` title/description, privacy level dan pilihan lain sesuai API; `is_aigc=true` jika materi foto memang AI-generated dan labelnya diwajibkan; jangan menganggap semua konten yang ditulis AI otomatis memenuhi kategori gambar AI-generated tanpa menilai isi visual.
- API mengembalikan `publish_id` untuk pengecekan status kemudian, bukan URL posting otomatis.

For Upload as Draft:
- `post_mode: MEDIA_UPLOAD`, scope `video.upload`. Pengguna masih perlu menyelesaikan publikasi di aplikasi TikTok; status aplikasi harus `uploaded_draft`, bukan `published`.

**Catatan UX/kepatuhan:** Periksa persyaratan TikTok untuk edit caption, preview, watermark, musik, privacy dan kontrol user. Auto-posting tanpa interaksi pengguna mungkin tidak sesuai ketentuan review atau use case aplikasi; jangan menganggap sakelar Auto-Publish Laravel mengesampingkan TikTok policy.

**Contoh request foto (ilustrasi; URL/domain harus terverifikasi):**

```json
{
  "media_type": "PHOTO",
  "post_mode": "DIRECT_POST",
  "post_info": {
    "title": "Ringkasan teknologi hari ini",
    "description": "Lima poin utama tentang perkembangan teknologi. #Teknologi",
    "privacy_level": "SELF_ONLY",
    "disable_comment": false
  },
  "source_info": {
    "source": "PULL_FROM_URL",
    "photo_cover_index": 0,
    "photo_images": [
      "https://media.example.com/tiktok/c001/slide-1.jpg",
      "https://media.example.com/tiktok/c001/slide-2.jpg",
      "https://media.example.com/tiktok/c001/slide-3.jpg",
      "https://media.example.com/tiktok/c001/slide-4.jpg",
      "https://media.example.com/tiktok/c001/slide-5.jpg"
    ]
  }
}
```

Data di atas hanya contoh validasi payload. Privacy harus diperoleh dari pilihan yang ditampilkan saat itu; tidak menetapkan `SELF_ONLY` diam-diam sebagai pilihan tetap.

## 10. Social Account Manager & Review Queue

- Tombol **Hubungkan TikTok** diikuti OAuth, bukan halaman input username/password.
- Setiap row akun menampilkan avatar, display name, platform, granted scopes, status koneksi, kapan token diperbarui, dan tombol Hubungkan Ulang/Putuskan.
- Banyak akun TikTok boleh tersedia secara bersamaan dan dipilih dengan checkbox pada Detail Antrian Review.
- Per akun target: pilih mode yang disetujui (`DIRECT_POST` atau `MEDIA_UPLOAD`), tampilkan author/nickname, pilih privacy terbaru, preview JPG, caption edit, dan status.
- Preview/acknowledgement wajib dibuat sebelum Direct Post; apabila konteks automasi tidak dapat memenuhi syarat UI/kebijakan, opsi langsung dipublikasikan harus dinonaktifkan dan pengguna menggunakan alur draft/manual.
- Untuk setiap target: simpan status terpisah, rate limit, `publish_id`, dan status poll; jangan mengulang posting sukses saat target lain gagal.
- Sistem Laravel Publishing Queue adalah eksekutor API; Hermes hanya memberi draft/rekomendasi tanpa access token.

## 11. App Review dan risiko kelayakan

**PENTING untuk rencana user:** TikTok secara eksplisit menyatakan aplikasi **tidak boleh sekadar private/personal**, dan Content Sharing Guidelines menyebut utilitas untuk mengunggah ke akun milik sendiri/tim sebagai contoh *not acceptable*. Oleh sebab itu, jika AI Newsroom benar-benar dibatasi penggunaan pribadi, approval untuk Content Posting API publik berisiko ditolak. Jangan mengubah cerita penggunaan kepada reviewer: pilih strategi produk yang sah atau gunakan publishing manual sebagai fallback.

Checklist sebelum submit:

- App memiliki website publik yang bukan hanya login/landing, nama dan ikon konsisten.
- Privacy Policy, Terms, kontak, penjelasan penggunaan dan penghapusan data jelas.
- Login Kit dan Content Posting API telah ditambahkan, scope hanya sesuai kebutuhan.
- Redirect URI HTTPS benar; domain sumber gambar terverifikasi.
- Sandbox integration lengkap; demo video end-to-end mulai Connect TikTok, consent, multiple accounts, preview, pilih privacy, upload photo draft/direct post, status, revoke.
- Seluruh UX mematuhi content sharing guidelines (pilihan privacy tanpa default, edit caption, tidak ada watermark promosi yang melanggar).
- Review dan **Content Posting API audit** dibedakan; izin Login Kit tidak sama dengan izin direct public posting.
- Sebelum lulus audit, direct posts terbatas menjadi private/SELF_ONLY (serta pembatasan akun/kuota). TikTok dapat memberlakukan batas lain per app/account.
- Approval tidak dijamin; aktifkan feature flag `tiktok_direct_post_enabled` hanya setelah kemampuan diverifikasi.

## 12. Risiko dan kontrol keamanan

| Risiko | Kontrol |
|---|---|
| CSRF/OAuth account swapping | random state + one-time consumed + session binding |
| Auth code leakage | no URLs in log, no frontend exchange |
| Secret/token exposure | Laravel encryption at rest, no JSON serialization, TLS, backup secret protection |
| Race refresh token rotation | distributed per-account lock, atomic update |
| SSRF/media URL exposure | only owned, verified media domain; signed expiring URLs only if TikTok can fetch them; never trust arbitrary external URL |
| Posting ganda | idempotency ledger per `content_revision_id` + account + mode; reconcile status before retry |
| User action bypass | require approval, allowed scopes and creator-info selection for Direct Post |
| Unapproved public publishing | feature flag disabled until verified audit |
| Unsupported analytics | show `not_supported`, not fake 0 values |
| Provider policy change | adapter versioned and integration smoke tests |

## 13. Acceptance criteria / test cases

| ID | Skenario | Ekspektasi |
|---|---|---|
| TT-01 | Tombol Hubungkan | Redirect ke URL resmi dengan `state` dan scope minimal |
| TT-02 | OAuth sukses akun A | Akun A tersimpan; tidak ada token di React |
| TT-03 | OAuth sukses akun B | Akun A dan B tetap tersimpan |
| TT-04 | Reconnect akun A | Baris A diperbarui, bukan duplikat |
| TT-05 | Callback salah/expired state | Ditolak, tidak ada akun baru |
| TT-06 | Callback replay | Ditolak |
| TT-07 | User menolak consent | Error terkelola tanpa perubahan akun |
| TT-08 | Scope tanpa `video.publish` | Direct Post tidak tersedia |
| TT-09 | Token stored | Database berisi ciphertext, bukan plain token |
| TT-10 | Refresh berhasil | Access **dan** refresh token baru disimpan atomik |
| TT-11 | Refresh paralel | Hanya satu operasi sukses per akun; tidak menghilangkan token terbaru |
| TT-12 | Refresh invalid_grant | Status reconnect_required + alert |
| TT-13 | Disconnect | Revoke jika memungkinkan + hapus tokens lokal |
| TT-14 | Pilih tiga akun TikTok | Tiga publish target dan status independen |
| TT-15 | Akun tanpa scope upload | Upload Draft disabled |
| TT-16 | Direct Photo init | 5 URL HTTPS dari verified media host, cover index 0 |
| TT-17 | Foto URL tidak valid | Blok sebelum kirim ke TikTok |
| TT-18 | Creator Info / privacy | Data fresh; user memilih opsi valid secara eksplisit |
| TT-19 | Response hanya publish_id | Status processing, bukan published |
| TT-20 | App belum audited | Publikasi publik tidak diklaim tersedia; mode uji terbatas |
| TT-21 | Upload as Draft sukses | Status uploaded_draft, user harus menyelesaikan di TikTok |
| TT-22 | Publish timeout/retry | Rekonsiliasi status dahulu; tidak mengirim ganda |
| TT-23 | Token di error logs | Redacted semua secret |
| TT-24 | App personal-use review | Dokumen menyebut risiko penolakan, bukan mengklaim layak otomatis |

## 14. Tahapan implementasi untuk Codex

1. **P0 — Audit repo**: cek Social Account Manager, migrations, RBAC, queue, konfigurasi URL publik, dan teknologi yang benar-benar terpasang.
2. **P1 — OAuth sandbox**: Meta-independent TikTok adapter, state transaction, exchange, user info, multi-account upsert, encrypted cast, logout/disconnect.
3. **P2 — Token lifecycle**: scheduler & queue refresh dengan locking, revoke dan observability.
4. **P3 — UI & Review Queue**: connect/reconnect, checkbox akun, capabilities/scopes, privacy selection, preview, per-target statuses.
5. **P4 — Photo Posting Sandbox**: verified media domain, creator info, init, status polling, error handling; jangan aktifkan direct public posting.
6. **P5 — Policy audit**: evaluasi apakah penggunaan AI Newsroom memenuhi intended use TikTok; jika tidak, gunakan metode manual/draft yang diizinkan.
7. **P6 — Go-live hanya setelah izin**: App Review/Content Posting Audit, smoke test, monitoring dan rollback.

## 15. Keputusan desain

- `SocialProviderInterface` memisahkan TikTok/Instagram/Threads/Facebook Pages; semua dapat menggunakan `social_accounts` dengan identitas provider berbeda.
- `TikTokOAuthService` hanya mengelola identity & token; `TikTokPublishingAdapter` hanya mengelola publishing.
- Tidak ada direct TikTok token dari React → Hermes; akses hanya oleh Laravel backend.
- Parsing RSS dan penilaian oleh agent **tidak** relevan pada OAuth; AI workflow hanya menyediakan content revision siap review.
- Keberhasilan connect tidak berarti aplikasi sudah disetujui untuk mempublikasikan secara publik.
- Dokumen ini **desain** untuk Codex, bukan klaim telah berjalan di VPS.
