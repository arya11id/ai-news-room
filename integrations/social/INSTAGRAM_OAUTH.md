> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 5 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# AI Newsroom — Rancangan Teknis OAuth Instagram Multi-Account

**Versi:** 1.0 · **Tanggal:** 15 Desember 2026 · **Status:** Target design, belum diimplementasikan · **Implementor:** OpenAI Codex

## 0. Keputusan arsitektur

- Backend Laravel 13 / PHP 8.5, PostgreSQL, Laravel Queue & Scheduler, frontend React/Inertia/Tailwind.
- Memungkinkan sejumlah akun Instagram Professional (Business/Creator) dihubungkan secara independen ke satu instalasi AI Newsroom; satu akun boleh dipilih sebagai target pada sejumlah konten.
- Untuk tahap awal, gunakan *Instagram API with Instagram Login* bila tersedia pada Meta App. Bila Meta App baru hanya menawarkan Unified Login/Facebook Login for Business, gunakan provider alternatif yang **terpisah**, bukan mencampur endpoint dan scope kedua alur.
- Laravel bertanggung jawab penuh atas OAuth, token, publishing API, audit, dan callback. Hermes/9Router/Laya **tidak pernah menerima token atau app secret**.
- Auto-publish OFF sampai izin dan kelayakan publikasi tervalidasi.

## 1. Persiapan Meta Developer App

1. Buat/login ke https://developers.facebook.com, buat Meta Developer App sesuai use case Instagram profesional.
2. Di Meta App Dashboard aktifkan Instagram product/use case, kemudian cek apakah **API setup with Instagram login / Business Login for Instagram** tersedia. Meta mengubah onboarding dari waktu ke waktu; bila opsi tersebut tidak tersedia, dokumentasikan jalur alternatif **Facebook Login for Business / Unified Login** dan ikuti permission/endpoint jalur tersebut, bukan menebak.
3. Isi identitas aplikasi, icon, email kontak, domain, **Privacy Policy URL**, **Data Deletion Instructions / callback** apabila diwajibkan dan Terms URL yang relevan.
4. Pada Business Login settings, daftarkan redirect URI persis `https://DOMAIN_ANDA/social/instagram/callback` (HTTPS) dan salin Instagram App ID & App Secret. Perhatikan trailing slash harus sama.
5. Siapkan akun Instagram Professional Business/Creator untuk pengujian; pastikan pengguna tester/role dan akun aset diset sesuai persyaratan Meta.
6. Gunakan scopes minimal `instagram_business_basic` + `instagram_business_content_publish` (untuk Instagram Login). Jangan minta manage messages/comments sampai modul inbox benar-benar diperlukan. Scope untuk Facebook Login **berbeda** (`instagram_basic`, `instagram_content_publish`, plus izin Page yang relevan).
7. Pilih **Standard Access** untuk akun profesional milik/dikelola tim yang didaftarkan ke aplikasi; bila perlu melayani akun profesional luar yang tidak Anda miliki/kelola, ajukan **Advanced Access** dan App Review sesuai ketentuan Meta.
8. Uji connect → baca `/me` → publish test via API → reconnect → disconnect di akun tester sebelum produksi.

Referensi: https://developers.facebook.com/documentation/instagram-platform/instagram-api-with-instagram-login/business-login dan https://www.postman.com/meta/instagram/documentation/6yqw8pt/instagram-api

## 2. Kontrak UI

Rute `/settings/social-accounts` (React/Inertia):

- Satu baris per akun `platform=instagram`, menunjukkan avatar, username, IG user ID tersembunyi sebagian, status, granted scopes, expiry, last refresh, last tested, `Hubungkan Ulang`, `Uji Koneksi`, `Putuskan`.
- `Hubungkan Instagram` selalu memulai transaksi OAuth **baru**, tidak menimpa daftar akun lama.
- Jika autentikasi Instagram sedang login ke akun berbeda, tampilkan petunjuk pilihan akun di situs Instagram; fitur `force_reauth` hanya bila didukung dan diperlukan.
- Jika akun yang sama dihubungkan lagi, **update koneksi yang sama** (upsert unique account key), tanpa duplikasi.
- Pada Detail Review, checkbox multi-akun hanya aktif jika granted publish scope dan connection status valid. Cek ulang token dan izin tepat sebelum post.

## 3. Alur OAuth (Instagram Login)

1. User terautentikasi dengan permission `social_accounts.connect` menekan Hubungkan.
2. `GET /social/instagram/redirect`: Laravel membuat random OAuth state 32+ byte, menyimpan hash state pada cache dengan TTL 10 menit dan `user_id`, `intent`, `redirect_uri`, `provider`, `consumed=false`, lalu redirect ke URL resmi dari App Dashboard ditambah state. Jangan pakai user-provided redirect URI.
3. Pengguna memberi persetujuan di domain Instagram, lalu Meta redirect callback dengan `code` dan `state` atau `error`.
4. `GET /social/instagram/callback`: Laravel memvalidasi state konstan-waktu, sekali-pakai, TTL, cocok dengan session/user dan provider; tangani cancel/error tanpa menyimpan token. Jangan log `code`.
5. Laravel menukar code dengan short-lived token secara **server-to-server**; lalu menukar menjadi long-lived token melalui `graph.instagram.com/access_token`.
6. Ambil profil dari API yang sesuai jalur login, mis. `GET https://graph.instagram.com/{PINNED_API_VERSION}/me?fields=user_id,username,account_type` — verifikasi nama field terhadap versi resmi/response test, jangan mengandalkan tebakan. Instagram-scoped `user_id` dari response token dapat dipakai untuk identitas tanpa memaksa field profil yang tidak didukung.
7. Dalam transaksi PostgreSQL, upsert `social_accounts` via `(provider, provider_account_id, provider_app_id)` (dan scope tenancy/workspace bila ada), simpan token encrypted, token timestamps, scopes, dan status. Jangan menyimpan token pendek jika token panjang berhasil diperoleh.
8. Redirect ke daftar akun dengan flash status, **tanpa token di URL**.

Endpoints resmi Instagram Login:
- Authorization: `https://www.instagram.com/oauth/authorize`
- Code exchange: `POST https://api.instagram.com/oauth/access_token` (multipart/form-data)
- Long-lived exchange: `GET https://graph.instagram.com/access_token` (`grant_type=ig_exchange_token`)
- Refresh: `GET https://graph.instagram.com/refresh_access_token` (`grant_type=ig_refresh_token`)

Token long-lived berlaku sekitar 60 hari; simpan waktu berlaku menggunakan `expires_in` yang sebenarnya, jangan hard-code tanggal. Jadwalkan refresh saat tersisa 7–14 hari, dengan lock per akun, dan cek syarat eligibility Meta (misal token telah berumur setidaknya 24 jam). Jika gagal permanen, status `needs_reconnect` dan blok publikasi akun itu. Meta bisa mencabut token sewaktu-waktu.

## 4. Struktur data (PostgreSQL)

`social_accounts` (contoh kolom):

| Column | Type | Fungsi |
|---|---|---|
| id | uuid PK | ID internal |
| provider | varchar(32) | `instagram` |
| auth_flow | varchar(32) | `instagram_login` / `facebook_business_login` |
| provider_app_id | varchar(128) | App ID yang membuat koneksi |
| provider_account_id | varchar(128) | Instagram-scoped user ID; simpan sebagai string |
| username | varchar(255) | Nama user dapat berubah |
| account_type | varchar(32) nullable | Business/Creator |
| access_token | text | **Encrypted cast** |
| refresh_token | text nullable | **Encrypted cast** bila jalur OAuth menyediakan |
| expires_at | timestamptz nullable | Berlaku sampai |
| scopes | jsonb | Izin aktual |
| status | varchar(32) | connected/needs_reconnect/revoked/error |
| last_verified_at | timestamptz nullable | Terakhir diuji |
| last_refreshed_at | timestamptz nullable | Terakhir refresh |
| connected_by_user_id | FK users | Audit |
| disconnected_at | timestamptz nullable | Audit |
| created_at / updated_at | timestamptz | Audit |

Unique constraint: `(provider, provider_app_id, provider_account_id)` dalam lingkup workspace yang dipilih. Jika nanti multitenant, tambahkan `workspace_id` ke unique index. Akun sama yang dikoneksikan lagi harus **upsert**, bukan membuat duplikat. Jangan menghapus history posting saat disconnect.

Tabel tambahan: `oauth_connection_attempts` (tanpa raw code/token), `social_account_events` (audit), `social_token_refresh_attempts`, `publish_targets`, `publish_attempts`.

Model:
```php
protected function casts(): array
{
    return [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'scopes' => 'array',
        'expires_at' => 'datetime',
        'last_verified_at' => 'datetime',
    ];
}
```

Encrypted cast adalah fitur Laravel 13; gunakan `TEXT` untuk data terenkripsi. `APP_KEY` disimpan di secret storage yang terlindungi, dipertahankan dalam backup dan rotasi mengikuti `APP_PREVIOUS_KEYS`/strategi Laravel.

## 5. Route & service Laravel

```php
// routes/web.php: auth, verified, permission, throttle middleware
Route::middleware(['auth', 'verified', 'can:social_accounts.connect'])
    ->group(function () {
        Route::get('/social/instagram/redirect', [InstagramOAuthController::class, 'redirect'])
            ->name('social.instagram.redirect');
        Route::get('/social/instagram/callback', [InstagramOAuthController::class, 'callback'])
            ->name('social.instagram.callback');
    });
```

**Catatan:** Pengamanan callback tidak boleh hanya mengandalkan izin `can` pada user biasa; callback harus memvalidasi **session + OAuth state** dan menampilkan error tanpa redirect terbuka. Bila kebijakan browser cookie/samesite menghambat callback, gunakan signed, single-use server-side authorization attempt dengan strategi yang diuji, bukan melemahkan CSRF proteksi.

Service yang dianjurkan:
```
app/Services/Social/Contracts/SocialOAuthProvider.php
app/Services/Social/Instagram/InstagramLoginOAuthProvider.php
app/Services/Social/Instagram/FacebookBusinessOAuthProvider.php
app/Services/Social/SocialAccountRepository.php
app/Jobs/Social/RefreshInstagramToken.php
app/Jobs/Social/VerifyInstagramConnection.php
app/Jobs/Social/PublishInstagramCarousel.php
```

Pseudocode request token (Instagram Login):
```php
$short = Http::asForm()->timeout(15)->post(
    'https://api.instagram.com/oauth/access_token',
    [
        'client_id' => config('services.instagram.app_id'),
        'client_secret' => config('services.instagram.app_secret'),
        'grant_type' => 'authorization_code',
        'redirect_uri' => config('services.instagram.redirect_uri'),
        'code' => $code,
    ]
)->throw()->json();

// Normalize documented flat/wrapped response without assuming arbitrary nested data.
// Extract short-lived token + Instagram scoped ID, validate both nonempty.

$long = Http::timeout(15)->get('https://graph.instagram.com/access_token', [
    'grant_type' => 'ig_exchange_token',
    'client_secret' => config('services.instagram.app_secret'),
    'access_token' => $shortToken,
])->throw()->json();

// Validate long.access_token and expires_in, save encrypted in transaction.
```

**Bukan drop-in production code**: buat exception handling, retry classification (jangan retry OAuth code sekali-pakai secara membabi buta), validation shape, scope validation, audit log, and test fakes. Gunakan timeout, rate limit, dan masked logging. TLS certificate verification harus aktif.

`.env` di VPS (jangan commit):
```dotenv
INSTAGRAM_AUTH_FLOW=instagram_login
INSTAGRAM_APP_ID=YOUR_INSTAGRAM_APP_ID
INSTAGRAM_APP_SECRET=SET_IN_SECRET_STORE
INSTAGRAM_REDIRECT_URI=https://YOUR_DOMAIN/social/instagram/callback
INSTAGRAM_GRAPH_API_VERSION=VERSION_VERIFIED_IN_META_DOCS
```

## 6. App Review & peluncuran

### Standard Access
- Cocok untuk akun Instagram profesional yang Anda miliki/kelola dan telah didaftarkan dalam Meta App dengan user roles/tester sesuai persyaratan.
- Verifikasi semua akun target termasuk multi-account authorization dalam kondisi app development/standard access.

### Advanced Access
- Diperlukan untuk melayani akun profesional pihak ketiga yang bukan milik/dikelola developer sesuai ketentuan Meta.
- Persiapkan business verification jika diminta, privacy policy dan data deletion flow, domain publik HTTPS, test accounts, dan screencast lengkap:
  1. login AI Newsroom;
  2. klik Hubungkan Instagram;
  3. tampil consent Meta;
  4. kembali dan tampil akun;
  5. membuat draft 5 slide;
  6. memilih akun;
  7. approval + memublikasikan test carousel;
  8. memeriksa hasil dan disconnect.
- Jelaskan untuk apa setiap permission dipakai; minta yang minimum. Siapkan akun reviewer dan instruksi yang dapat direproduksi. Review tidak otomatis disetujui.
- Simak kewajiban App Review, Data Use Checkup, persyaratan Business Verification yang berlaku pada App Dashboard; ini dapat berubah.

## 7. Keamanan

- Anti-CSRF OAuth `state` acak, TTL 10 menit, sekali pakai, mengikat user/session/provider; redirect URI statis whitelist.
- App Secret dan token hanya di backend; `access_token` dan `refresh_token` encrypted, tidak diserialisasi ke Inertia props/JSON respons dan tidak masuk logs, exception, Telescope/Horizon, atau job payload.
- Izinkan hanya pengguna berwenang menghubungkan/memutuskan akun, mengubah pilihan target, dan melakukan posting; audit seluruh tindakan.
- Token refresh di queue memakai per-account distributed lock + idempotency; hasil refresh tidak terhapus oleh job lama.
- App disajikan lewat HTTPS, Nginx rate limiting/throttle, secure session cookies, secret backup/rotation.
- Tetapkan status terpisah: `connection_status`, `editorial_status`, `render_status`, dan `publish_target_status`.
- Sebelum publish: izin aktif, sumber gambar legal, render revision sesuai approval, token segar, format sesuai platform, deduplikasi idempotency.
- Deauthorization/data deletion request perlu ditangani sesuai mekanisme Meta serta kebijakan retensi dan hak pengguna.

## 8. Acceptance Criteria & test cases

| ID | Given/When | Expected |
|---|---|---|
| IG-OAUTH-01 | Admin klik hubungkan | Redirect ke host Meta/Instagram dan state unik |
| IG-OAUTH-02 | Callback dengan state salah/expired/replay | Ditolak, token tidak disimpan |
| IG-OAUTH-03 | User menolak consent | Error ramah, akun lama tetap |
| IG-OAUTH-04 | OAuth valid | Akun baru muncul, token terenkripsi, izin dibaca |
| IG-OAUTH-05 | Hubungkan akun kedua | Dua akun Instagram muncul, tidak menimpa akun pertama |
| IG-OAUTH-06 | Hubungkan ulang akun sama | Upsert existing connection, tidak duplikat |
| IG-OAUTH-07 | Token mendekati expiry | Refresh terjadwal berhasil dan ter-audit |
| IG-OAUTH-08 | Token revoked/expired | Status needs_reconnect, publikasi diblok |
| IG-OAUTH-09 | Reviewer memilih 2 akun | Dua publish targets independen |
| IG-OAUTH-10 | IG A sukses, IG B gagal | Tidak melakukan publish ulang IG A |
| IG-OAUTH-11 | User tanpa izin membuka callback/start | Ditolak sesuai policy |
| IG-OAUTH-12 | React memanggil akun list | Tidak ada raw token atau secret dalam response |
| IG-OAUTH-13 | Publish permission tidak ada | Akun tidak dapat dipilih untuk posting |
| IG-OAUTH-14 | Revisi konten setelah approval | Perlu validasi/approval ulang sebelum publish |
| IG-OAUTH-15 | Logout/putus koneksi | Token tak digunakan lagi, riwayat posting tetap ada |

## 9. Instruksi implementasi Codex

1. Audit lebih dulu versi Laravel, tabel sosial, auth/RBAC, dan Meta App onboarding yang benar-benar tersedia.
2. Rancang migrasi database dan provider interface. Tidak mengubah kode produksi tanpa backup.
3. Implementasikan Instagram Login flow secara terpisah dari Facebook Business Login.
4. Buat fake HTTP tests yang meliputi sukses, cancel, state replay, expired code, scope missing, token refresh, multi-account, disconnect.
5. Uji dengan **dua akun Instagram Professional** yang Anda kendalikan; tidak perlu real posting ke publik sebelum approval manual.
6. Catat temuan jika UI Meta 2026 hanya menawarkan Unified Login dan buat ADR untuk jalur yang dipilih.
7. Jangan menghubungkan langsung Hermes ke token atau memilih otomatis semua akun sebagai target posting.

## Referensi resmi

- Meta Business Login for Instagram: https://developers.facebook.com/documentation/instagram-platform/instagram-api-with-instagram-login/business-login
- Meta Instagram Platform API: https://developers.facebook.com/docs/instagram/platform/instagram-api
- Meta/Postman Instagram API: https://www.postman.com/meta/instagram/documentation/6yqw8pt/instagram-api
- Meta App Review: https://developers.facebook.com/docs/app-review/
- Laravel 13 encryption: https://laravel.com/docs/13.x/encryption
- Laravel 13 encrypted cast: https://laravel.com/docs/13.x/eloquent-mutators
- Laravel 13 HTTP client: https://laravel.com/docs/13.x/http-client
