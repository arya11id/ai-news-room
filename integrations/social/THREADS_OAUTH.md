> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 5 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# AI Newsroom — Threads Multi-Account OAuth Technical Design

**Versi:** 1.0  
**Tanggal acuan:** 15 Desember 2026  
**Status:** Blueprint/target implementasi — **belum** dikonfigurasi atau diuji di Meta App/VPS aktual.  
**Platform:** Laravel 13, PHP 8.5, React + Inertia + Tailwind, PostgreSQL, Laravel Queue, Ubuntu VPS tanpa Docker, OpenAI Codex.  
**Cakupan:** Koneksi beberapa akun Threads via OAuth resmi, enkripsi token, lifecycle, permissions, App Review, pengujian, integrasi publishing AI Newsroom.

> **Sumber utama (Meta):** [Get Started](https://developers.facebook.com/documentation/threads/get-started), [Get Access Tokens](https://developers.facebook.com/documentation/threads/get-started/get-access-tokens-and-permissions), [Long-lived Tokens](https://developers.facebook.com/documentation/threads/get-started/long-lived-tokens), [Customize Threads Use Case](https://developers.facebook.com/documentation/development/create-an-app/threads-use-case), [App Review](https://developers.facebook.com/documentation/resp-plat-initiatives/individual-processes/app-review). Periksa ulang endpoint, nama permission, format respons dan review checklist saat instalasi. Dokumentasi lama/Postman dapat masih menampilkan domain `graph.threads.net`; dokumen resmi saat ini mencontohkan `graph.threads.com`.

## 1. Keputusan arsitektur

- Gunakan **Threads OAuth Authorization Code**; **jangan** meminta password Threads dan jangan memakai token Instagram sebagai token Threads.
- Satu aplikasi Laravel dan satu konfigurasi Threads App dapat menyimpan **N akun Threads** independen. Penambahan akun kedua tidak mengganti akun pertama.
- Pengguna dashboard login dengan Laravel; tindakan `Hubungkan Threads` mengotorisasi akun Threads yang sedang dipilih pada layar consent Meta.
- Access token, app secret, grant info hanya dapat diakses server-side. React, Hermes, Laya, 9Router tidak menerima token platform.
- Laravel `ThreadsOAuthService` menangani OAuth, `SocialAccountRepository` menyimpan koneksi, `ThreadsPublisher` memublikasikan via Laravel Queue; Hermes hanya membuat konten dan saran distribusi.
- Otorisasi konten/akun tetap di Laravel RBAC; **Auto Draft** dan **Auto Publish** dipisahkan. Publikasi memakai approval dan per-target status.

```mermaid
flowchart TD
 A[React: Hubungkan Threads] --> B[Laravel GET /integrations/threads/connect]
 B --> C[Cache OAuth state + owner + TTL]
 C --> D[threads.com OAuth authorization]
 D --> E[GET /integrations/threads/callback]
 E --> F{state cocok, masih berlaku, sekali pakai?}
 F -- no --> X[Tolak + audit tanpa menyimpan code/token]
 F -- yes --> G[Server POST /oauth/access_token]
 G --> H[Exchange token menjadi long-lived]
 H --> I[GET /me dan verifikasi scopes]
 I --> J[Upsert social_accounts secara atomik]
 J --> K[Enkripsi token dan simpan expires_at]
 K --> L[Dashboard koneksi + checkbox akun di Review]
 L --> M[Laravel publish job per account]
```

## 2. Meta Developer App: langkah konfigurasi

1. Masuk ke [Meta for Developers](https://developers.facebook.com/apps/), buat atau pilih aplikasi yang mendukung use case **Access the Threads API**. Jangan memilih setup Facebook/Instagram OAuth saja lalu menganggap Threads otomatis aktif.
2. Tambahkan **Threads API use case**, kemudian buka bagian **Use Cases / Customize / Settings** sesuai tampilan Meta saat itu.
3. **Gunakan Threads App ID dan Threads App Secret**, bukan Facebook App ID/Secret yang mungkin tampil berdampingan. Meta secara eksplisit menyatakan dapat ada dua pasang identitas aplikasi.
4. Daftarkan URI HTTPS callback **persis** `https://newsroom.example.com/integrations/threads/callback` pada **Valid OAuth Redirect URIs**. Perhatikan trailing slash dan path; harus identik dengan parameter saat code exchange.
5. Daftarkan **Deauthorize callback URL** dan **Data Deletion Requests URL** yang memenuhi kewajiban Meta; misalnya `https://newsroom.example.com/webhooks/meta/threads/deauthorize` dan `/webhooks/meta/threads/data-deletion`. Buat endpoint yang memvalidasi tanda tangan/pesan sesuai jenis callback sebelum menghapus data.
6. Isi nama aplikasi, ikon, contact email, Privacy Policy publik, data deletion instructions/callback, dan dokumen yang diminta pada dashboard; tentukan domain dan HTTPS valid.
7. Untuk pengembangan: undang **Threads Tester** lewat App Roles → Add People dan minta mereka menerima undangan melalui Threads Settings → Account → Website permissions. Developer/admin roles saja jangan diasumsikan otomatis identik dengan Threads Tester.
8. Bila akan melayani non-role users, ajukan izin yang diperlukan untuk **App Review** dan publish app sesuai petunjuk Meta.
9. Untuk publishing gambar/carousel, CDN/media harus bisa diakses publik oleh server Meta ketika proses publikasi, tanpa cookie/Basic Auth.

> Pengujian lokal: gunakan domain HTTPS staging dengan callback terdaftar. Jangan mengandalkan `localhost`/HTTP yang mungkin ditolak konfigurasi OAuth.

## 3. Permissions: prinsip least privilege

| Scope | Fungsi AI Newsroom | Tahap |
|---|---|---|
| `threads_basic` | Profil/identitas dan dasar Threads API | **Wajib** |
| `threads_content_publish` | Publikasi konten Threads | MVP jika publishing |
| `threads_manage_insights` | Analytics akun/post | Saat modul analytics diaktifkan |
| `threads_read_replies` | Membaca balasan | Fase social inbox |
| `threads_manage_replies` | Membalas/mengelola reply | Fase social inbox |
| `threads_keyword_search` | Riset posting Threads publik melalui API yang didukung | Fase Social Trend Intelligence, setelah persetujuan |
| `threads_manage_mentions` | Mengelola mention sesuai API | Opsional lanjutan |
| `threads_delete` | Menghapus post sesuai izin | Opsional lanjutan, jangan diminta MVP |

**MVP direkomendasikan:** `threads_basic,threads_content_publish`. Analytics diminta melalui penambahan permission saat fiturnya siap dan sudah didukung/diapprove, bukan meminta semua izin di awal. Preview consent harus menerangkan tindakan yang diminta.

## 4. OAuth authorization dan callback

### 4.1 Endpoint / domain menurut dokumentasi Meta terbaru

```text
GET  https://threads.com/oauth/authorize
POST https://graph.threads.com/oauth/access_token
GET  https://graph.threads.com/access_token?grant_type=th_exchange_token&...
GET  https://graph.threads.com/refresh_access_token?grant_type=th_refresh_token&...
GET  https://graph.threads.com/me?fields=id,username,...
```

Catatan: `/me` dan fields harus diverifikasi terhadap Graph API/permission yang berlaku. Tulis domain di config, bukan tersebar di controller. Meta Postman lama dapat memakai `graph.threads.net`.

### 4.2 OAuth start

```http
GET /integrations/threads/connect
Authorization: Laravel authenticated session
```

- Backend memverifikasi izin `social_accounts.connect` dan memilih konfigurasi Threads App.
- Buat `state = bin2hex(random_bytes(32))`; simpan **hash state**, `user_id`, `expires_at` (mis. 10 menit), `provider=threads`, `intent=connect` pada cache yang terpusat.
- Saat callback: validasi `state`, kaitkan ke user/sesi yang memulai, dan **consume sekali** menggunakan lock atau operasi atomik (cache `pull` biasa belum tentu menjamin atomicity di semua driver).
- Redirect via HTTP 302 ke authorization URL; parameter `client_id`, `redirect_uri`, `scope`, `response_type=code`, dan `state` wajib untuk desain keamanan kita (meskipun Meta menyebut state opsional).
- Hindari open redirects; redirect akhir hanya ke route internal yang diizinkan.

### 4.3 Callback

```http
GET /integrations/threads/callback?code=...&state=...
GET /integrations/threads/callback?error=access_denied&state=...
```

- Jika user menolak, catat event, tampilkan pemberitahuan tanpa menyimpan akun.
- Wajib cocokkan state, user pemilik, masa berlaku, dan pastikan tidak dipakai ulang.
- Tukarkan code **server-side**, `POST` form-data (jangan log credential): `client_id`, `client_secret`, `code`, `grant_type=authorization_code`, `redirect_uri` **exact match**.
- Exchange short-lived token menjadi long-lived sebelum disimpan sebagai koneksi aktif.
- Ambil `user_id` yang dikembalikan token exchange dan profil `/me`; validasi identitas akun. Gunakan response `user_id` untuk identitas stabil jika profil tidak mengembalikan seluruh field opsional.
- Simpan permission yang benar-benar diberikan; jangan menganggap semua `requested_scopes` disetujui.
- Jika pemeriksaan identitas, exchange long-lived, atau database gagal: jangan menyimpan koneksi `connected` parsial; gunakan transaksi dan status error yang dapat dipulihkan.
- Hapus code/token dari URL aplikasi setelah callback (redirect bersih), dan sanitasi log web server/reverse proxy untuk query callback.

## 5. Siklus token Threads

**Menurut dokumentasi Meta:**

- Authorization code: sekali pakai, dapat ditukar hingga 1 jam; aplikasi kita membatasi `state` ~10 menit.
- Short-lived Threads token: valid ~1 jam.
- Long-lived token: valid **60 hari**; bisa di-refresh ketika berumur **minimal 24 jam** dan **belum kedaluwarsa**.
- Permission grant: **90 hari**; refresh token memperpanjang grant bagi **akun publik**; untuk **akun privat**, grant tidak otomatis diperpanjang sehingga memerlukan re-authorize saat habis.
- Jika token expired/revoked atau refresh gagal definitif: ubah status `reauth_required` dan tampilkan **Hubungkan Ulang**.

**Rencana scheduler:** job harian mencari token yang akan berakhir dalam 10–14 hari (dengan syarat age >= 24 jam), mengunci per akun saat refresh; tangani rate limits / transient errors dengan backoff; simpan token baru dan `expires_in` secara atomik. Jangan me-refresh token setiap request.

## 6. Database PostgreSQL

Gunakan model koneksi lintas platform `social_accounts` yang sama dengan Instagram, dengan `platform='threads'` dan kredensial terpisah.

### 6.1 `social_accounts`

```sql
CREATE TABLE social_accounts (
 id BIGSERIAL PRIMARY KEY,
 platform VARCHAR(32) NOT NULL,
 provider_app_id VARCHAR(100) NOT NULL,
 platform_user_id VARCHAR(128) NOT NULL,
 username VARCHAR(255),
 display_name VARCHAR(255),
 avatar_url TEXT,
 connected_by_user_id BIGINT NOT NULL REFERENCES users(id),
 access_token_encrypted TEXT NOT NULL,
 scopes JSONB NOT NULL DEFAULT '[]'::jsonb,
 token_expires_at TIMESTAMPTZ,
 grant_expires_at TIMESTAMPTZ,
 profile_visibility VARCHAR(20),
 status VARCHAR(32) NOT NULL DEFAULT 'connected',
 last_verified_at TIMESTAMPTZ,
 last_refresh_at TIMESTAMPTZ,
 disconnected_at TIMESTAMPTZ,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
 updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
 UNIQUE(platform, provider_app_id, platform_user_id)
);
CREATE INDEX idx_social_accounts_refresh ON social_accounts(platform, status, token_expires_at);
```

**Tambahan migrasi:** bila tabel `social_accounts` sudah ada dari Instagram, jangan menjalankan `CREATE TABLE` baru; buat migration non-destruktif menambah atribut yang belum ada, dan pertahankan foreign key relasi `publish_targets`. `provider_app_id` boleh berupa public app ID, bukan secret. Untuk single-install milik pribadi, `connected_by_user_id` berperan sebagai audit, bukan tenant isolasi; izin akun dikelola RBAC.

### 6.2 `oauth_connection_attempts`

| Kolom | Tujuan |
|---|---|
| `id`, `provider`, `initiated_by` | Identitas transaksi |
| `state_hash`, `expires_at`, `consumed_at` | Anti-CSRF dan replay |
| `status`, `failure_code` | Audit tanpa token |
| `created_at` | Diagnostik |

Sebaiknya state aktif di cache dengan TTL + atomic consume, sedangkan audit attempt disimpan DB tanpa raw code/token/state.

### 6.3 `social_token_events`

Catat waktu percobaan refresh, status (success/temporary_failure/reauth), error ter-redaksi, dan operator. Jangan mencatat token.

## 7. Laravel 13 — struktur implementasi

```text
app/
 ├── Http/Controllers/Integrations/ThreadsOAuthController.php
 ├── Services/Social/Threads/ThreadsOAuthService.php
 ├── Services/Social/Threads/ThreadsGraphClient.php
 ├── Jobs/Social/RefreshThreadsTokenJob.php
 ├── Jobs/Social/PublishThreadsPostJob.php
 ├── Models/SocialAccount.php
 ├── Policies/SocialAccountPolicy.php
 └── Support/OAuth/StateStore.php
config/services.php
routes/web.php
```

### 7.1 `.env` dan `config/services.php`

```dotenv
THREADS_APP_ID=          # Threads App ID, bukan Facebook App ID
THREADS_APP_SECRET=      # simpan hanya di VPS/secret store
THREADS_REDIRECT_URI=https://newsroom.example.com/integrations/threads/callback
THREADS_OAUTH_BASE=https://threads.com
THREADS_GRAPH_BASE=https://graph.threads.com
```

```php
// config/services.php
'threads' => [
    'app_id' => env('THREADS_APP_ID'),
    'app_secret' => env('THREADS_APP_SECRET'),
    'redirect_uri' => env('THREADS_REDIRECT_URI'),
    'oauth_base' => env('THREADS_OAUTH_BASE', 'https://threads.com'),
    'graph_base' => env('THREADS_GRAPH_BASE', 'https://graph.threads.com'),
],
```

### 7.2 Route Laravel

```php
use App\Http\Controllers\Integrations\ThreadsOAuthController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/integrations/threads/connect', [ThreadsOAuthController::class, 'connect'])
        ->name('threads.connect');
    Route::get('/integrations/threads/callback', [ThreadsOAuthController::class, 'callback'])
        ->name('threads.callback');
});
```

**Perhatian:** callback dalam session `web` harus mempertahankan sesi login saat redirect Meta; tangani session expiry dengan aman. Tidak semua deploy (mobile browser/ITP) menjamin cookie akan tetap tersedia. Jika session hilang, jangan asal memasangkan koneksi ke `auth()->id()` baru; fail closed dan minta mulai ulang.

### 7.3 Potongan kode OAuth URL (ilustrasi)

```php
public function authorizationUrl(string $state): string
{
    $params = http_build_query([
        'client_id' => config('services.threads.app_id'),
        'redirect_uri' => config('services.threads.redirect_uri'),
        'scope' => implode(',', ['threads_basic', 'threads_content_publish']),
        'response_type' => 'code',
        'state' => $state,
    ], '', '&', PHP_QUERY_RFC3986);

    return rtrim(config('services.threads.oauth_base'), '/')
        . '/oauth/authorize?' . $params;
}
```

### 7.4 Tukar authorization code ke token (ilustrasi)

```php
use Illuminate\Support\Facades\Http;

public function exchangeCode(string $code): array
{
    return Http::asForm()
        ->connectTimeout(5)
        ->timeout(20)
        ->post(rtrim(config('services.threads.graph_base'), '/') . '/oauth/access_token', [
            'client_id' => config('services.threads.app_id'),
            'client_secret' => config('services.threads.app_secret'),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => config('services.threads.redirect_uri'),
        ])->throw()->json();
}
```

### 7.5 Exchange dan refresh long-lived (ilustrasi)

```php
public function exchangeLongLived(string $shortToken): array
{
    return Http::connectTimeout(5)->timeout(20)
        ->get(config('services.threads.graph_base') . '/access_token', [
            'grant_type' => 'th_exchange_token',
            'client_secret' => config('services.threads.app_secret'),
            'access_token' => $shortToken,
        ])->throw()->json();
}

public function refreshLongLived(string $longToken): array
{
    return Http::connectTimeout(5)->timeout(20)
        ->get(config('services.threads.graph_base') . '/refresh_access_token', [
            'grant_type' => 'th_refresh_token',
            'access_token' => $longToken,
        ])->throw()->json();
}
```

**Wajib:** redaksi query string/token pada HTTP debug logging, reverse proxy, exception tracing dan APM; batasi egress hanya ke host resmi, timeout/retry aman, jangan log request body berisi code/secret. Kode di atas belum mencakup full transaction, permission introspection, atau persistence.

### 7.6 Eloquent token encryption

```php
protected function casts(): array
{
    return [
        'access_token_encrypted' => 'encrypted',
        'scopes' => 'array',
        'token_expires_at' => 'datetime',
        'grant_expires_at' => 'datetime',
        'last_refresh_at' => 'datetime',
    ];
}
```

Field `access_token_encrypted` berisi ciphertext **sekali** melalui Eloquent cast. Pastikan tidak mengenkripsi manual lalu mengenkripsi ulang dengan cast. Saat mengganti `APP_KEY`, gunakan prosedur key rotation Laravel dan backup aman. Jangan membuat token atau client secret dapat dibaca melalui `toArray()`, Inertia props, model serializer, logs, atau debug toolbar; tambahkan `$hidden = ['access_token_encrypted'];`.

## 8. Multi-account dan pilihan target publikasi

1. Klik `Hubungkan Threads` → OAuth → backend mendapat `platform_user_id` akun A → row A dibuat.
2. Klik lagi `Hubungkan Threads` → pengguna mengotorisasi akun B → row B dibuat; row A tetap ada.
3. Hubungkan ulang akun A → `upsert` row A berdasarkan `(platform, provider_app_id, platform_user_id)`; token dan scopes diperbarui.
4. Jika satu akun sudah terhubung oleh operator lain, ikuti kebijakan kepemilikan aplikasi/RBAC. Jangan membuat duplikasi token untuk akun yang sama tanpa kebutuhan bisnis.
5. Dalam **Detail Antrian Review** tampilkan checkbox setiap akun yang `connected`, memiliki `threads_content_publish`, dan lolos media compatibility check.
6. Dispatch `publish_targets` per account; koneksi `threads_001` gagal tidak menyebabkan duplicate post di `threads_002`. Gunakan idempotency key internal `(content_revision_id, social_account_id, publish_intent_id)` dan reconcile pada timeout.
7. Untuk posting ulang setelah edit slide, render revision harus sama dengan revision yang disetujui editor.

## 9. OAuth dan publishing tidak sama

OAuth yang berhasil **belum** membuktikan carousel siap diterbitkan. Integrasi tahap berikutnya harus menguji `content_publish` permission, media URL publik, container creation, publish response, status per target, serta API rate limiting. Media untuk Threads harus ditempatkan pada URL yang dapat diakses server Meta selama pengambilan. Laravel Publisher tetap menjadi satu-satunya pihak yang memegang token; agent Hermes tidak boleh memiliki scope direct publish.

## 10. App Review dan go-live

| Kasus | Rencana akses |
|---|---|
| Pengujian akun Threads dengan Threads Tester role yang menerima undangan | Dev/test mode tanpa App Review publik |
| Hanya anggota internal dengan role app yang valid | Dapat diuji sesuai kebijakan role dan Meta |
| Akun non-role/klien/pengguna umum | App Review untuk permission yang diperlukan, app published |

**Checklist:**

- Meta App dengan Threads use case + callback HTTPS + deauthorize + data deletion.
- Privacy Policy, kontak, ikon, dan info aplikasi yang valid.
- Jelaskan mengapa `threads_basic`, `threads_content_publish`, lalu opsional `threads_manage_insights` diperlukan.
- Video screencast login consent → akun tersimpan → review carousel → pilih akun Threads → posting uji → tautan post; tunjukkan UI dan penggunaan permission secara jelas.
- Akses reviewer: account test/instruksi langkah demi langkah dengan data non-sensitif; proses harus dapat dijalankan reviewer.
- Pengujian pencabutan consent, penghapusan data, token expired, privacy dan compliance.
- Jika Meta meminta business verification/Tech Provider verification, penuhi sesuai use case; ini bukan syarat universal untuk semua aplikasi pribadi.

Tidak perlu mengajukan permission komentar, keyword search, dan DM yang belum dipakai.

## 11. Security, compliance, observability

- HTTPS+HSTS, CSRF OAuth state dan callback session binding, nonce TTL, rate limit start/callback, API egress allowlist.
- Enkripsi token at rest, secrets hanya di VPS, least privilege RBAC, audit login/disconnect/token refresh, retention policy dan data deletion.
- Tidak mengirim token Threads ke browser/AI agent; log `request_id`, `social_account_id`, status, error code yang disanitasi, durasi. Jangan log code/token/raw response.
- Ketika user mencabut akses di Threads, callback deauthorization/refresh failure mengubah status akun; UI menyediakan reconnect dan clear credential.
- Terapkan soft disconnect dan token erasure; patuhi permintaan penghapusan data pribadi dari provider.
- Keamanan callback data deletion/deauthorization mengikuti kontrak payload Meta, termasuk validasi tanda tangan `signed_request` jika dipakai. Jangan memberi endpoint delete publik tanpa autentikasi payload.

## 12. Acceptance criteria / test plan

| ID | Skenario | Expected |
|---|---|---|
| TH-01 | Connect akun Threads A | Row A + username + scopes tersimpan |
| TH-02 | Connect akun Threads B | Row B baru; A tidak tertimpa |
| TH-03 | Reconnect akun A | Update token di row A, tanpa duplikasi |
| TH-04 | Callback state hilang/berbeda | Ditolak, tidak ada token tersimpan |
| TH-05 | Callback state replay | Ditolak |
| TH-06 | User membatalkan OAuth | Status informatif, tidak mengubah akun lama |
| TH-07 | Redirect URI tidak sama | Server menolak dan error ditangani |
| TH-08 | Token short-lived → long-lived | Waktu expired yang benar tersimpan |
| TH-09 | Token valid, >24 jam, mendekati expiry | Refresh aman, no duplicate concurrent refresh |
| TH-10 | Token sudah expired/revoked | `reauth_required`, posting ditahan |
| TH-11 | Scope publish tidak diberikan | Akun tidak bisa dipilih untuk posting |
| TH-12 | User Threads privat, permission grant expired | Reauthorization diperlukan |
| TH-13 | Publish A sukses, B gagal | Status independen, tidak posting ulang A |
| TH-14 | Delete/disconnect | Token terhapus dan account tidak bisa publish |
| TH-15 | User tidak punya RBAC permission | Tidak boleh connect/reconnect/disconnect |
| TH-16 | Error/log/Inertia response | Tidak ada token, app secret, atau auth code |
| TH-17 | Staging + reviewer non-role | Perizinan App Review diverifikasi pada Meta |
| TH-18 | Uji carousel dan media | URL media dapat di-fetch provider, output sesuai format |

## 13. Implementasi bertahap untuk Codex

**Phase T0 — Prerequisites:** audit aplikasi tanpa perubahan; Meta Threads App, HTTPS, valid redirect, roles/tester, secret handling.  
**Phase T1 — OAuth:** model/migration, state store, connect + callback, token exchange, connect 2 akun, unit tests.  
**Phase T2 — Lifecycle:** long-lived refresh, permission inspection, audit, reconnect/revoke.  
**Phase T3 — UI:** Social Account Manager status, connect/reconnect/disconnect, checkbox target pada Review.  
**Phase T4 — Publishing:** Threads media adapter, post creation, queue, idempotency/reconciliation, publish logs.  
**Phase T5 — App Review:** screencast, privacy/data deletion, reviewer access; ajukan sesuai kebutuhan.

**Definition of Done:** dua akun Threads terhubung secara independen; token tidak pernah bocor ke React/log/Hermes; refresh berjalan sesuai aturan; publishing per akun memiliki status terpisah; seluruh skenario TH-01–TH-18 lulus atau ditandai blocked dengan alasan dan bukti.

## 14. Instruksi singkat untuk Codex

> Implementasikan integrasi multi-account Threads di Laravel 13 dengan pola SocialProviderAdapter. Ikuti dokumen ini dan official Meta Threads docs. Jangan langsung membuat Meta App, menerbitkan posting nyata, mengaktifkan auto-publish, atau mengubah secret produksi tanpa otorisasi. Mulai dari audit existing `social_accounts` serta provider Instagram OAuth agar model DB reusable. Buat migrasi non-destruktif, service, callback, encryption, token lifecycle, UI React/Inertia/Tailwind, dan automated tests. Uji dua akun Threads tester dan catat hasil; jangan klaim berhasil tanpa pengujian akun nyata.

---

### Referensi

1. [Meta — Get started with Threads API](https://developers.facebook.com/documentation/threads/get-started)
2. [Meta — Get access tokens and permissions](https://developers.facebook.com/documentation/threads/get-started/get-access-tokens-and-permissions)
3. [Meta — Long-lived tokens and refresh](https://developers.facebook.com/documentation/threads/get-started/long-lived-tokens)
4. [Meta — Customize Threads API use case](https://developers.facebook.com/documentation/development/create-an-app/threads-use-case)
5. [Meta — App Review](https://developers.facebook.com/documentation/resp-plat-initiatives/individual-processes/app-review)
6. [Meta — Threads API Postman](https://www.postman.com/meta/threads/documentation/dht3nzz/threads-api)
