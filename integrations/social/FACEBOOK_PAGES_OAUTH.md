> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 5 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# AI Newsroom — Facebook Pages Multi-Account OAuth Technical Design

**Versi:** 1.0 · **Tanggal:** 15 Desember 2026 · **Status:** rancangan, belum terimplementasi · **Target:** Laravel 13 / PHP 8.5 / React 19 + Inertia / Tailwind CSS 4 / PostgreSQL · **Implementer:** OpenAI Codex.

> **Ruang lingkup:** menghubungkan banyak Facebook Pages melalui satu atau lebih identitas Facebook; memilih Page yang ingin disimpan; mengamankan token; menyediakan kemampuan publikasi dan analytics sesuai izin. Ini **bukan** akses posting ke profil Facebook pribadi. Instagram dan Threads tetap menggunakan provider OAuth berbeda walaupun boleh berbagi Meta App bila konfigurasi memungkinkan.
>
> **Peringatan dokumentasi:** Versi Graph API, menu Meta App, persyaratan verification dan skema Facebook Login for Business dapat berubah. Codex wajib membandingkan rincian di dokumen ini dengan Meta App Dashboard serta docs resmi pada saat instalasi. `v27.0` dalam contoh adalah placeholder yang harus dikonfirmasi sebagai versi yang dipilih secara resmi.

## 1. Sasaran dan acceptance criteria

- Admin klik **Hubungkan Facebook Pages** pada Social Account Manager; pengguna diarahkan ke dialog persetujuan Facebook resmi tanpa memasukkan password ke AI Newsroom.
- Sesudah callback, tampil **halaman pemilihan Page** berisi Page ID, nama, avatar jika tersedia, dan tugas pengguna (`tasks`). Pengguna dapat mencentang beberapa Page dalam satu sesi.
- Satu Page menjadi satu `social_accounts` record; menjalankan OAuth berikutnya dapat menambahkan Page dari akun Facebook lain, tanpa menimpa Page lama.
- Hubungkan kembali Page yang identik → **upsert** token/permission; tidak menduplikasi Page.
- Token User dan token Page terenkripsi di server; tidak muncul pada props Inertia, respons API, log, error, queue payload, atau browser storage.
- Tiap Page memiliki health dan `can_publish` sendiri; halaman review hanya menampilkan Page yang benar-benar siap.
- Penerbitan berjalan per Page dengan status independen, approval editorial wajib sesuai setting, dan retry tidak menciptakan posting duplikat.
- Disconnect menghapus/menonaktifkan kredensial lokal serta mencoba revoke grant bila endpoint dan izin mendukung; UI menjelaskan jika pengguna juga harus mencabut akses melalui Facebook.
- App Review/Advanced Access untuk Page di luar role/test assets disiapkan, bukan diasumsikan sudah lolos.

## 2. Perbedaan dari Instagram/Threads

**Facebook Pages:** pengguna mengotorisasi **identitas Facebook (User)**; kemudian backend mendapatkan **daftar Page** yang diberi akses melalui Graph API `/me/accounts`. Satu login bisa menghasilkan banyak Page. Token Page bukan sinonim User Token. Page tasks atau akses granular dapat membatasi Page mana yang boleh diposting meski terlihat pada daftar.

**Instagram:** login profesional dapat dilakukan lewat jalur Instagram Login tersendiri. **Threads:** memiliki Threads OAuth sendiri. Jangan menyatukan endpoint, scopes, masa token, atau tipe token ketiga platform hanya karena pemilik akun sama.

## 3. Persiapan Meta Developer App

1. Buat/login Meta Developer di https://developers.facebook.com/apps/ dan pilih jenis/use case yang menyediakan **Facebook Login** atau **Facebook Login for Business**, menurut opsi dashboard aktual.
2. Tetapkan `App ID`, `App Secret`, nama aplikasi, domain aplikasi, kontak, URL **Privacy Policy**, **Terms of Service**, instruksi **Data Deletion**, dan data bisnis bila dibutuhkan.
3. Siapkan **HTTPS domain publik** untuk web app dan callback, misalnya `https://newsroom.example.com/oauth/facebook/callback`; tambahkan exact URI ke **Valid OAuth Redirect URIs** dan lakukan pemeriksaan URI.
4. Aktifkan Client OAuth Login dan Web OAuth Login bila konfigurasi yang dipilih memerlukannya; gunakan mode HTTPS, strict redirect matching, dan validasi domain.
5. Tambahkan admin/developer/tester yang sesuai, pastikan akun tester memiliki akses Page yang benar-benar akan diuji.
6. Jika UI Meta menawarkan **Business Login configuration ID**, simpan ID itu pada secret configuration. Implementasi **harus memilih salah satu flow yang sah**: Facebook Login OAuth `scope=...` atau Facebook Login for Business `config_id=...`; jangan mengirim parameter yang tidak didukung secara sembarangan.
7. Catat versi Graph API di `.env`, namespace callback, permission yang disetujui, app mode, dan hak akses Advanced/Standard.
8. Gunakan Page nyata yang dikelola tester, bukan profil personal, untuk smoke test.

### Permissions minimal (publikasi Page)

| Permission | Tujuan | Dibutuhkan pada fase |
|---|---|---|
| `pages_show_list` | Mengakses daftar Page yang pengguna kelola melalui `/me/accounts` | MVP OAuth |
| `pages_read_engagement` | Mengakses konten dan metadata Page tertentu, sering merupakan permission dependensi | MVP OAuth/validasi |
| `pages_manage_posts` | Membuat posting Page | MVP publishing |
| `read_insights` | Insights Page jika endpoint metrik yang dipilih memerlukannya | Analytics lanjutan |
| `pages_manage_engagement` | Mengelola interaksi Page yang diizinkan | Social Inbox fase berikutnya |
| `pages_read_user_content` | Akses konten yang dibuat pengguna pada Page saat benar-benar dibutuhkan | Social Inbox fase berikutnya |
| `pages_manage_metadata` | Webhook/Page settings tertentu saat benar-benar dibutuhkan | Webhooks fase berikutnya |

**Catatan:** `business_management` bukan izin default yang harus diminta untuk sekadar menyambungkan dan memposting Page; tambahkan hanya jika workflow Business Manager tertentu mewajibkannya. Dependencies dan kebutuhan permission final harus diverifikasi pada endpoint/Graph API version yang digunakan. Gunakan **least privilege**: `pages_show_list,pages_read_engagement,pages_manage_posts` pada MVP publishing.

Rujukan resmi:
- https://developers.facebook.com/docs/graph-api/reference/user/accounts/
- https://developers.facebook.com/docs/graph-api/reference/page/feed/
- https://developers.facebook.com/docs/graph-api/reference/page/photos/
- https://developers.facebook.com/docs/graph-api/guides/error-handling
- https://developers.facebook.com/docs/apps/review/

## 4. OAuth flow dan state machine

```mermaid
sequenceDiagram
  participant UI as React/Inertia
  participant L as Laravel OAuth Controller
  participant F as Facebook OAuth
  participant G as Graph API
  participant DB as PostgreSQL
  UI->>L: GET /oauth/facebook/redirect
  L->>DB: Simpan nonce state hash, user_id, TTL, consumed=false
  L-->>UI: 302 ke consent Meta (scope/config_id)
  UI->>F: Login + grant Page permissions
  F->>L: GET /oauth/facebook/callback?code=...&state=...
  L->>DB: Verifikasi state sekali pakai + user/session + TTL
  L->>G: Exchange code -> short-lived User Token
  L->>G: Exchange -> long-lived User Token (bila didukung)
  L->>G: GET /me/accounts?fields=id,name,access_token,tasks
  L->>DB: Simpan pilihan kandidat pada temporary encrypted server storage
  L-->>UI: Redirect /settings/social/facebook/select-pages
  UI->>L: POST /oauth/facebook/select-pages (Page IDs dipilih)
  L->>DB: Upsert Page + encrypted Page Tokens + tasks
  L-->>UI: Redirect /settings/social?connected=...
```

**Rincian kontrol OAuth:**
- `state` 32+ random bytes, cookie sesi HttpOnly + SameSite=Lax + Secure, TTL 5–10 menit, compare secara konstan, *single use*, kaitkan dengan authenticated Laravel user; callback `error=access_denied` ditangani aman.
- `redirect_uri` harus identik dengan yang dikirim saat exchange code dan didaftarkan di Meta App.
- Jangan mempercayai Page ID pilihan React: cek Page ID **berasal dari sesi OAuth sementara pengguna yang sama** dan token candidate yang server terima.
- Jika login memiliki beberapa Page dan user memilih satu saja, jangan otomatis menyimpan semua Page, meskipun tersedia tokennya.
- Token kandidat dari langkah OAuth dibatasi TTL dan diproteksi dengan encryption server-side; hapus setelah dipilih/gagal/expired.
- Metadata identitas User Facebook disimpan hanya bila perlu untuk memanajemen owner/reauthorization, dengan minimisasi data.
- User Facebook dapat mengubah granular permissions, memilih sebagian Page, atau tidak memberi izin posting; server harus memverifikasi actual granted scopes/tasks, bukan asumsi karena callback sukses.

## 5. Contoh konfigurasi Laravel

`.env` (jangan commit nilai sebenarnya):

```dotenv
META_FACEBOOK_APP_ID=your-app-id
META_FACEBOOK_APP_SECRET=your-app-secret
META_FACEBOOK_GRAPH_VERSION=v27.0
META_FACEBOOK_REDIRECT_URI=https://newsroom.example.com/oauth/facebook/callback
# Only when Facebook Login for Business configuration is used:
META_FACEBOOK_CONFIG_ID=
```

`config/services.php`:

```php
'facebook_pages' => [
    'client_id' => env('META_FACEBOOK_APP_ID'),
    'client_secret' => env('META_FACEBOOK_APP_SECRET'),
    'graph_version' => env('META_FACEBOOK_GRAPH_VERSION', 'v27.0'),
    'redirect' => env('META_FACEBOOK_REDIRECT_URI'),
    'config_id' => env('META_FACEBOOK_CONFIG_ID'),
    'scopes' => ['pages_show_list','pages_read_engagement','pages_manage_posts'],
],
```

`routes/web.php`:

```php
use App\Http\Controllers\Social\FacebookPageOAuthController;

Route::middleware(['auth', 'verified', 'can:manage-social-accounts'])->group(function () {
    Route::get('/oauth/facebook/redirect', [FacebookPageOAuthController::class, 'redirect'])
        ->name('facebook.oauth.redirect');
    Route::get('/oauth/facebook/callback', [FacebookPageOAuthController::class, 'callback'])
        ->name('facebook.oauth.callback');
    Route::get('/settings/social/facebook/select-pages', [FacebookPageOAuthController::class, 'selectPageView'])
        ->name('facebook.oauth.select-view');
    Route::post('/oauth/facebook/select-pages', [FacebookPageOAuthController::class, 'savePages'])
        ->middleware('throttle:10,1')
        ->name('facebook.oauth.save-pages');
});
```

**Catatan keamanan:** jalur callback menggunakan middleware session yang sama, `state` tervalidasi, dan berhasil ditautkan ke pemilik internal. Jika callback browser kehilangan sesi login, **gagalkan dengan aman**, jangan menciptakan akun tak bertuan.

## 6. Service contoh — redirect dan pemanggilan Graph API

Contoh kode ini **skeleton teknis**, bukan library OAuth production-ready. Implementasi nyata wajib melengkapi exception handling, state storage, token exchange, permission inspection, logging tanpa token, dan pengujian.

```php
<?php
namespace App\Services\Social\Facebook;

use Illuminate\Support\Facades\Http;

final class FacebookGraphClient
{
    private function endpoint(string $path): string
    {
        return 'https://graph.facebook.com/'
            . config('services.facebook_pages.graph_version')
            . '/' . ltrim($path, '/');
    }

    public function exchangeCode(string $code): array
    {
        return Http::acceptJson()
            ->timeout(20)->retry(2, 250)
            ->get($this->endpoint('oauth/access_token'), [
                'client_id' => config('services.facebook_pages.client_id'),
                'client_secret' => config('services.facebook_pages.client_secret'),
                'redirect_uri' => config('services.facebook_pages.redirect'),
                'code' => $code,
            ])->throw()->json();
    }

    public function extendUserToken(string $shortToken): array
    {
        return Http::acceptJson()->timeout(20)
            ->get($this->endpoint('oauth/access_token'), [
                'grant_type' => 'fb_exchange_token',
                'client_id' => config('services.facebook_pages.client_id'),
                'client_secret' => config('services.facebook_pages.client_secret'),
                'fb_exchange_token' => $shortToken,
            ])->throw()->json();
    }

    public function listPages(string $userToken): array
    {
        return Http::acceptJson()->timeout(20)
            ->withToken($userToken)
            ->get($this->endpoint('me/accounts'), [
                'fields' => 'id,name,access_token,tasks',
                'limit' => 100,
            ])->throw()->json();
    }
}
```

**Implementation notes:**
- `/me/accounts` dapat berpaginasi; lanjutkan cursor dengan Graph API pagination yang tervalidasi, tidak mengambil URL pagination eksternal arbitrer. Official Meta Postman menampilkan contoh `fields=name,access_token,tasks`.
- `retry()` hanya untuk request yang aman/idempotent; jangan retry tindakan membuat post tanpa pemeriksaan status eksternal.
- HTTP logging/APM harus menyaring `client_secret`, `code`, `access_token`, URL/query authorization, dan HTTP response bodies berisi token.
- Untuk produksi, kirim token via `Authorization: Bearer` jika endpoint mendukung; Meta juga mendukung token pada parameter tertentu, namun hindari query token untuk mengurangi risiko log leakage.
- Untuk security ekstra, periksa dukungan `appsecret_proof` dengan HMAC-SHA256 pada panggilan Graph API yang relevan.

## 7. Penyimpanan PostgreSQL dan Eloquent

### Tabel `social_accounts` (shared antarplatform)

| Kolom | Tipe usulan | Tujuan |
|---|---|---|
| `id` | `uuid` | Kunci internal |
| `platform` | `varchar(32)` | `facebook_page` |
| `meta_app_id` | `varchar(128)` | Identitas Meta App |
| `platform_account_id` | `varchar(128)` | Facebook Page ID |
| `display_name` | `varchar(255)` | Nama Page |
| `username` | `varchar(255) NULL` | Username Page jika tersedia |
| `profile_image_url` | `text NULL` | Foto Page jika diperbolehkan |
| `access_token` | `text NULL` | **Ciphertext** Page token |
| `token_expires_at` | `timestamptz NULL` | NULL berarti unknown, **bukan** jaminan token tidak akan kedaluwarsa |
| `scopes` | `jsonb` | Scopes granted |
| `tasks` | `jsonb` | Page tasks dari Graph API |
| `connection_status` | `varchar(32)` | `connected`, `limited`, `reauth_required`, `revoked`, `error` |
| `can_publish` | `boolean` | Hasil validasi capability |
| `last_verified_at` | `timestamptz NULL` | Waktu test API berhasil |
| `created_by` | `foreignId / uuid` | Pengguna yang menghubungkan |
| `timestamps` | Laravel timestamps | Audit |

Buat unique index `UNIQUE(platform, meta_app_id, platform_account_id)`; untuk operasi atomic upsert gunakan unique constraint nyata. Perhatikan `created_by` menentukan **identitas penyambung**, bukan otorisasi per-Page untuk seluruh staf; permission internal RBAC tetap terpisah.

### Tabel `social_oauth_grants`

Mencatat `provider`, `meta_app_id`, `facebook_user_id` (jika diperlukan), `created_by`, user token terenkripsi, `token_expires_at`, granted scopes, `status`, `last_validated_at`; Page dapat menunjuk grant yang menyediakannya (`social_accounts.oauth_grant_id`). Dengan begitu, perubahan izin User Token terhadap beberapa Page dapat didiagnosis. Model relasi bisa memakai `social_oauth_grants` dan foreign key UUID.

### Tabel `oauth_attempts` / transient state

`state_hash`, `user_id`, `provider`, `expires_at`, `consumed_at`, callback context dan target redirect internal. Simpan ephemeral candidate list/token secara terenkripsi di cache server atau database dengan TTL. **Jangan menyimpan raw `state`**.

### Eloquent

```php
protected function casts(): array
{
    return [
        'access_token' => 'encrypted',
        'scopes' => 'array',
        'tasks' => 'array',
        'can_publish' => 'boolean',
        'token_expires_at' => 'immutable_datetime',
        'last_verified_at' => 'immutable_datetime',
    ];
}
```

Gunakan `TEXT` untuk encrypted casts dan kunci Laravel `APP_KEY` rahasia; lakukan backup/rotation key secara terencana. Jangan mengekspos access token melalui `$model->toArray()`, Inertia shared props, serialisasi job, notifikasi email, logging, atau debug dump. Enkripsi database **tidak menggantikan** TLS, database access control, dan keamanan backup.

## 8. Pemilihan banyak Page pada UI

- Setelah callback sukses, tampilkan modal/halaman **Pilih Facebook Pages** (checkbox): Page name, Page ID tersingkat, current connection status, permission badge `Can Publish`, serta alasan jika tidak eligible.
- Aksi **Hubungkan Page Terpilih** upsert hanya ID yang dipilih dan lolos ownership/permission check.
- Jika Page sudah ada, tunjukkan `Hubungkan ulang`, bukan membuat duplikat.
- Beberapa Facebook User login bisa mengelola Page yang sama: lakukan **dedupe global** pada `(platform, meta_app_id, page_id)`. Jika kepemilikan/grant baru berbeda, tentukan kebijakan pergantian kredensial secara eksplisit dan audit penggantian.
- Hubungan Page dengan Instagram Professional boleh dicatat melalui metadata, tetapi satu Page tidak otomatis berarti punya izin mengakses Instagram.
- Jangan memperlihatkan Page yang tidak dipilih/diberi akses setelah selesai onboarding.

## 9. Validasi token dan manajemen masa berlaku

1. **User Token**: setelah code exchange, tukar ke long-lived token bila jalur yang digunakan mendukung; jangan menganggap token pengguna otomatis berlaku selamanya.
2. **Page Token**: berasal dari `/me/accounts`; masa hidup dan validitasnya tergantung jenis token, grant, peran Page, dan status app. **Jangan hardcode Page Token expired setelah 60 hari** atau menganggap token Page pasti abadi.
3. Jalankan health check terjadwal dengan request ringan yang diizinkan, periksa scopes/granular permissions, Page tasks, dan error Graph API. Rate-limit checks serta cache hasil.
4. Bila token dibatalkan, hak Page dicabut, password berubah, Meta App ditutup, atau user checkpoint: ubah `connection_status=reauth_required` (atau `limited` bila hanya satu capability hilang).
5. **Reauthorization** dilakukan dengan mengulang Facebook OAuth. Facebook Page Token tidak mempunyai mekanisme refresh token universal yang sama seperti OAuth TikTok/Threads; jangan mengarang endpoint refresh Page Token.
6. Bila Page token tersedia tetapi scope `pages_manage_posts`/task konten tidak ada, `can_publish=false` meski pembacaan profil Page berhasil.
7. Untuk publish job yang sudah menunggu, lakukan pemeriksaan status koneksi saat job dieksekusi, bukan hanya ketika dijadwalkan.

## 10. Integrasi dengan antrian review, carousel, dan kalender

**Per-target posting:** `publish_targets` berisi `content_project_id`, `social_account_id`, `scheduled_at`, `status`, `post_external_id`, `last_error_code`, `published_at`. Unik idempotency key `(content_revision_id, social_account_id, operation)` atau UUID idempotensi yang dilindungi transaksi.

**Facebook Page carousel 5 JPG:** Facebook Pages menggunakan alur **multi-photo post**: upload masing-masing foto ke `/{page-id}/photos` dengan `published=false` (jika didukung oleh versi API), kumpulkan photo IDs, lalu buat post ke `/{page-id}/feed` menggunakan `attached_media`. API ini **bukan** Instagram carousel; UI boleh menampilkan sebagai album/multi-photo post. Validasi urutan, jumlah gambar, format, dimensi, caption, dan visibilitas pada endpoint resmi yang dipilih sebelum aktivasi. Reference: https://developers.facebook.com/docs/graph-api/reference/page/photos/ .

**Kriteria publish wajib:** konten editorial approved + JPG final terbaru + URL/sumber valid sesuai kebijakan + hak publikasi Page + OAuth valid + `pages_manage_posts` + task yang sesuai + job lock + status hasil platform terkonfirmasi.

Jika satu carousel dipilih untuk 3 Facebook Pages, buat **3 publish targets dan 3 hasil publikasi berbeda**. Kegagalan Page B tidak boleh mengulang post Page A. Jika timeout setelah write dan respons tidak jelas, lakukan reconciliation ke Facebook sebelum mencoba lagi guna mencegah posting ganda.

## 11. App Review, Advanced Access, dan Go Live

**A. Pengembangan internal / test**
- Meta App dalam Development mode hanya dapat digunakan oleh pengguna dengan role yang sesuai, memakai Page yang memenuhi syarat pengujian dan permission yang tersedia untuk mode tersebut.
- Pengujian berhasil dengan Admin/Developer/Tester **bukan bukti** bahwa semua pengguna publik bisa menghubungkan Page.

**B. Menghubungkan Page milik pengguna/pihak lain**
- Ajukan **Advanced Access/App Review** untuk scopes yang memerlukannya (`pages_show_list`, `pages_read_engagement`, `pages_manage_posts`, dan permission lain jika dipakai).
- Business Verification atau persyaratan **Tech Provider Access Verification** mungkin diperlukan berdasarkan klasifikasi/fitur App Meta; cek dashboard saat submit.
- Pastikan aplikasi sesuai persyaratan **Live mode**, privacy policy, data deletion, instruksi review, dan kebutuhan bisnis.
- Rekam video demonstrasi yang memperlihatkan: login AI Newsroom, klik Hubungkan Facebook Pages, consent Facebook, pilih beberapa Page, tampil akun di dashboard, pilih satu Page untuk posting uji, lakukan publikasi, dan verifikasi post tampil pada Page; untuk analytics demonstrasikan endpoint data jika mengajukan permission terkait.
- Jelaskan penggunaan tiap permission yang diajukan dan sediakan test credentials yang aman bila reviewer memerlukannya. JANGAN memberikan akun Facebook pribadi atau password melalui chat.
- Review dan izin yang diberikan oleh Meta **bukan otomatis**; jangan membuka workflow publik secara umum sebelum berhasil memperoleh akses yang dibutuhkan.

Rujukan: https://developers.facebook.com/docs/apps/review/ , https://developers.facebook.com/docs/development/release/tech-providers , https://developers.facebook.com/docs/business-management-apis/2tier-bm-solution/pre-app-review-development/ .

## 12. Authorization dan security hardening

- Hanya role `Admin` dan role yang diberi `manage-social-accounts` dapat memulai OAuth atau menghapus/menukar koneksi. Permission `publish-content` terpisah dari permission OAuth.
- Authorization state binding terhadap user + session, CSRF untuk POST, signed redirect target, rate limiting, TLS, `Secure` cookies dan audit actions.
- OAuth scopes minimal; jangan meminta `pages_messaging`, `business_management`, atau izin lain jika tidak diperlukan.
- Tampilkan permissions dan kemampuan aktif per Page di dashboard; jangan menampilkan token lengkap.
- Server-side HTTP outbound allowlist ke domain Meta, timeout, retry terbatas, circuit breaker dan structured error mapping.
- Redact token/authorization code/secret dari Sentry/APM, SQL query logs, queue logs, exception traces, dan activity logs.
- Session OAuth dan candidate Page tokens memiliki TTL dan cleanup; saat user membatalkan proses, hapus token kandidat.
- Jangan memberikan Page access token ke Hermes/9Router/Laya atau React. AI Agent hanya menyarankan target dan caption; **Laravel social adapter** menjalankan API call.
- Data deletion handler dan retention policy wajib didefinisikan sebelum Go Live.

## 13. Rancangan endpoint internal Laravel

| Method | Path | Fungsi |
|---|---|---|
| `GET` | `/oauth/facebook/redirect` | Redirect ke Facebook consent |
| `GET` | `/oauth/facebook/callback` | Exchange code, resolve kandidat Page |
| `GET` | `/settings/social/facebook/select-pages` | UI pilihan Page |
| `POST` | `/oauth/facebook/select-pages` | Simpan Page pilihan |
| `GET` | `/api/social-accounts?platform=facebook_page` | Daftar Page terkoneksi (tanpa token) |
| `POST` | `/api/social-accounts/{id}/verify` | Test permission/connection |
| `POST` | `/api/social-accounts/{id}/disconnect` | Putuskan koneksi lokal/attempt revoke |
| `POST` | `/api/publish-targets` | Tambah Page sebagai target draft |
| `GET` | `/api/publish-targets/{id}` | Baca status publish target |

Gunakan Laravel policies dan permissions untuk seluruh endpoint; GET callback hanya untuk provider redirect, bukan tindakan pengguna selain penyelesaian OAuth. Audit `connected`, `reauthorized`, `capability_changed`, `disconnected`, dan `posting_failed`.

## 14. Acceptance test untuk Codex (minimal)

| ID | Skenario | Expected |
|---|---|---|
| FB-01 | User tidak login buka redirect | Ditolak/redirect login |
| FB-02 | Role tanpa izin membuka connect | 403 |
| FB-03 | OAuth dengan state invalid/expired/replayed | Gagal aman |
| FB-04 | User menekan Batalkan di Meta | Gagal aman, tanpa koneksi baru |
| FB-05 | User memiliki 3 Pages | Pilih 1, 2, atau 3 pada UI |
| FB-06 | Page tidak dicentang | Tidak disimpan |
| FB-07 | Page disimpan lalu OAuth ulang | Tidak duplikat, token di-update |
| FB-08 | 2 akun Facebook mengelola Page sama | Tetap satu Page, pergantian grant diaudit |
| FB-09 | Page tanpa izin posting | Terhubung terbatas, tidak eligible |
| FB-10 | Encrypted at rest | DB tidak berisi plaintext token |
| FB-11 | Props Inertia / logs | Token/code/secret tidak bocor |
| FB-12 | Facebook token dicabut | Status reauth_required |
| FB-13 | Koneksi valid namun task berubah | `can_publish` dihitung ulang |
| FB-14 | 3 Page dipilih untuk posting | 3 publish target independen |
| FB-15 | Publish Page A berhasil, B gagal | A tidak diulang saat retry B |
| FB-16 | Revisi konten setelah approval | Posting tertahan hingga approval revisi valid |
| FB-17 | Multi-photo post JPG 5 slide | Urutan/media benar, post ID disimpan |
| FB-18 | Graf API timeout setelah write | Reconciliasi sebelum retry, tidak duplikat |
| FB-19 | Review UI | Demo multi-Page + scope use case siap |
| FB-20 | Test user versus public user | App Review/Advanced gating diterapkan |

## 15. Urutan implementasi Codex

**P0: App Dashboard + konfigurasi secret** → **P1: migration + model + encrypted casts** → **P2: OAuth redirect/callback + security state** → **P3: list Pages + pilihan granular + upsert** → **P4: health/reauth/disconnect** → **P5: koneksi ke Review Queue multi-target** → **P6: multi-photo publisher + idempotensi** → **P7: App Review evidence + analytics permission**.

Codex harus: (a) audit database dan provider OAuth Instagram/Threads yang sudah dibuat jika ada; (b) reuse `social_accounts` dan komponen UI; (c) tambah provider `facebook_page` tersendiri; (d) implement feature tests dengan HTTP fakes; (e) test langsung dengan Graph API hanya setelah user mengonfirmasi Meta App serta akun test; (f) tidak pernah membuat post sungguhan tanpa persetujuan.

## 16. Open questions untuk audit sebelum eksekusi

- Meta App akan memakai Facebook Login konvensional atau **Facebook Login for Business** dengan configuration ID?
- Page milik user sendiri saja atau Page pihak lain yang memerlukan Advanced Access?
- Apakah analytics (`read_insights`) dan komentar dibutuhkan pada MVP, atau hanya publishing?
- Apakah integrasi langsung Meta saja atau adapter provider opsional seperti Repliz?

Pertanyaan ini tidak menghalangi penyusunan desain di atas; Codex dapat membuat interface provider dan default minimal untuk MVP, lalu mengunci implementasi final setelah inspeksi Meta Developer App.

---

**Status implementasi:** hanya rancangan teknis. Tidak ada OAuth provider, Meta App, ataupun Page yang dikonfigurasi pada VPS oleh pembuatan dokumen ini.
