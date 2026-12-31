<?php

namespace App\Http\Controllers;

use App\Domain\Social\AccountDirectory;
use App\Domain\Social\MetaFailure;
use App\Domain\Social\OAuthSessionService;
use App\Domain\Social\Providers\Facebook\FacebookPagesProvider;
use App\Domain\Social\Providers\Instagram\InstagramOAuthProvider;
use App\Domain\Social\Providers\MetaProvider;
use App\Domain\Social\Providers\Threads\ThreadsOAuthProvider;
use App\Domain\Social\SocialAccounts;
use App\Domain\Social\SocialOAuthManager;
use App\Models\SocialAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class SocialController
{
    private MetaProvider $provider;

    private SocialAccounts $store;

    private string $prefix;

    public function __construct(Request $request, private InstagramOAuthProvider $instagram, private ThreadsOAuthProvider $threads, private FacebookPagesProvider $pages)
    {
        $this->provider = match (true) {
            $request->is('api/social/threads/*') => $threads,
            $request->is('api/social/facebook_page/*') => $pages,
            default => $instagram,
        };
        $this->prefix = $this->provider->ticketPrefix();
        $this->store = new SocialAccounts($this->provider);
    }

    public function providers(): array
    {
        return ['instagram' => ['configured' => $this->instagram->enabled(), 'direct' => (bool) config('social.instagram.direct'), 'unified' => filled(config('social.instagram.unified_id')), 'publishing' => false],
            'facebook_page' => ['configured' => $this->pages->enabled(), 'publishing' => false],
            'threads' => ['configured' => $this->threads->enabled(), 'publishing' => false]];
    }

    public function preferences(Request $request, SocialAccount $account, \App\Domain\Social\AccountPreferences $preferences)
    {
        $label = ['present', 'nullable', 'string', 'max:80', 'not_regex:/[\p{Cc}\p{Cf}]/u'];
        $data = $request->validate($request->has('primary')
            ? ['primary' => ['required', 'boolean']]
            : ['alias' => $label, 'media' => $label]);
        $preferences->save($account, $request->user()->id, $data);

        return redirect('/social')->with('notice', 'Pengaturan akun disimpan.');
    }

    public function accounts(): array
    {
        return app(AccountDirectory::class)->accounts();
    }

    private function binding(Request $r): string
    {
        return $r->user()->id.':'.hash('sha256', $r->session()->getId());
    }

    private function pending(Request $r): string
    {
        return $this->prefix.'-selection:'.$this->binding($r);
    }

    public function index(Request $r)
    {
        $connect = $r->user()->can('connect', SocialAccount::class);
        $choices = [];
        if ($connect && $this->provider->enabled() && ($blob = Cache::get($this->pending($r)))) {
            [$result] = Crypt::decrypt($blob);
            $choices = array_values($result->accounts);
        }

        $threadsChoices = [];
        if ($connect && $this->threads->enabled() && ($blob = Cache::get($this->threads->ticketPrefix().'-selection:'.$this->binding($r)))) {
            [$result] = Crypt::decrypt($blob);
            $threadsChoices = array_values($result->accounts);
        }

        $pageChoices = [];
        if ($connect && $this->pages->enabled() && ($blob = Cache::get($this->pages->ticketPrefix().'-selection:'.$this->binding($r)))) {
            [$result] = Crypt::decrypt($blob);
            $pageChoices = array_values(array_map(fn ($page) => array_intersect_key($page, array_flip(['id', 'username', 'tasks'])), $result->accounts));
        }

        return Inertia::render('Social', [
            'pageChoices' => $pageChoices,
            'accounts' => $this->accounts(), 'providers' => $this->providers(), 'choices' => $choices, 'threadsChoices' => $threadsChoices,
            'connect' => $connect, 'disconnect' => $r->user()->can('disconnect', SocialAccount::class),
        ]);
    }

    private function current(SocialAccount $account): void
    {
        abort_unless($account->platform === $this->provider::PLATFORM && $account->provider_app_id === $this->provider->appId(), 404);
    }

    public function begin(Request $r, SocialOAuthManager $manager, ?SocialAccount $account = null)
    {
        abort_unless($this->provider->enabled(), 503);
        if ($account?->exists) {
            $this->current($account);
        }
        Cache::forget($this->pending($r));
        $url = $manager->begin($this->provider, $r->user(), $r->session()->getId());
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        DB::table('social_oauth_sessions')->where('state_hash', hash('sha256', $params['state']))
            ->update(['return_to' => $account?->exists ? '/social/'.$account->id : '/social']);
        $this->store->event($r->user(), 'oauth_started', $account?->exists ? $account : null);

        return Inertia::location($url);
    }

    public function finish(Request $r, SocialOAuthManager $manager)
    {
        abort_unless($this->provider->enabled(), 503);
        $ticket = $r->input('ticket');
        abort_unless(is_string($ticket) && preg_match('/^[a-f0-9]{64}\z/', $ticket), 400);
        $key = $this->prefix.'-ticket:'.hash('sha256', $ticket).':'.$this->binding($r);
        $blob = Cache::lock($key.':lock', 10)->block(2, fn () => Cache::pull($key));
        abort_unless($blob, 400);
        [$state,$code] = Crypt::decrypt($blob);
        $session = DB::table('social_oauth_sessions')->where('state_hash', hash('sha256', $state))->sole();
        $target = $session->return_to === '/social' ? null : (int) basename($session->return_to);
        Cache::forget($this->pending($r));
        if ($code === null) {
            app(OAuthSessionService::class)->consume($r->user(), $r->session()->getId(), $this->provider->appId(), $this->provider->redirectUri(), $state);
            $this->store->event($r->user(), 'cancelled');

            return redirect('/social')->with('notice', 'Otorisasi dibatalkan.');
        }
        try {
            $result = $manager->resolveIdentity($this->provider, $r->user(), $r->session()->getId(), $state, $code);
            $existing = SocialAccount::where('provider_app_id', $this->provider->appId())->where('platform', $this->provider::PLATFORM);
            $allowed = $target ? $existing->whereKey($target)->value('platform_account_id') : null;
            $used = $target ? [] : $existing->where('connection_status', '!=', 'disconnected')->pluck('platform_account_id')->all();
            $choices = array_filter($result->accounts, fn ($a) => $target ? $a['id'] === $allowed : ! in_array($a['id'], $used, true));
            if (! $choices) {
                throw new MetaFailure('no_match');
            }
            $pending = $result->only($choices);
            Cache::put($this->pending($r), Crypt::encrypt([$pending, $target, $session->provider_app_id]), 300);

            return redirect('/social')->with('notice', $this->provider === $this->pages ? 'Pilih Halaman Facebook dalam lima menit.' : 'Pilih akun '.ucfirst($this->provider::PLATFORM).' dalam lima menit.');
        } catch (MetaFailure $e) {
            $this->store->event($r->user(), 'oauth_failed', null, $e->reason);

            if ($this->provider === $this->pages) {
                return redirect('/social')->with('notice', match ($e->reason) {
                    'no_match' => 'Tidak ada Halaman baru yang bisa dipilih. Periksa akses Halaman di Facebook.',
                    'missing_permissions' => 'Izinkan akses daftar dan informasi Halaman di Facebook.',
                    'fb_code_rejected' => 'Facebook menolak pertukaran kode login. Mulai koneksi baru dari satu tab.',
                    'fb_long_rejected' => 'Facebook menolak perpanjangan akses. Periksa status izin aplikasi di Facebook.',
                    'fb_inspect_rejected' => 'Facebook menolak akses saat aplikasi memeriksa akun dan Halaman.',
                    'fb_code_missing_token', 'fb_long_missing_token' => 'Facebook tidak memberikan akses yang diperlukan untuk melanjutkan koneksi.',
                    'fb_expiry_missing', 'fb_expiry_invalid' => 'Masa berlaku akses Facebook tidak dapat dipastikan. Koneksi dihentikan sebelum penyimpanan.',
                    default => 'Koneksi Facebook Pages gagal. Periksa pengaturan login dan coba lagi.',
                });
            }

            if ($this->provider === $this->threads) {
                return redirect('/social')->with('notice', $e->reason === 'no_match' ? 'Pilih akun Threads lain atau hubungkan ulang akun yang sesuai.' : 'Koneksi Threads gagal. Periksa akses threads_basic.');
            }

            if (config('social.instagram.direct')) {
                return redirect('/social')->with('notice', match ($e->reason) {
                    'no_match' => 'Akun sudah terhubung atau berbeda dari akun yang dipilih. Periksa daftar akun.',
                    'missing_permissions' => 'Izinkan akses profil profesional Instagram saat masuk.',
                    'identity_changed' => 'Profil Instagram berbeda dari akun yang memberi izin. Silakan masuk kembali.',
                    default => 'Koneksi Instagram gagal. Periksa pengaturan Instagram Login dan coba lagi.',
                });
            }

            return redirect('/social')->with('notice', match ($e->reason) {
                'no_match' => 'Tidak ada akun yang cocok. Periksa akun profesional dan Halaman yang ditautkan.',
                'missing_permissions' => 'Izin Instagram atau Halaman belum lengkap. Periksa konfigurasi Meta.',
                default => 'Instagram belum dapat dihubungkan. Coba lagi nanti.',
            });
        }
    }

    public function select(Request $r)
    {
        abort_unless($this->provider->enabled(), 503);
        $key = $this->pending($r);
        $ids = $r->input('accounts');
        abort_unless(is_array($ids) && array_is_list($ids) && count($ids) > 0 && count($ids) <= 500 && count(array_filter($ids, 'is_string')) === count($ids) && count(array_unique($ids)) === count($ids), 400);
        Cache::lock($key.':lock', 15)->block(2, function () use ($key, $ids, $r) {
            $blob = Cache::get($key);
            abort_unless($blob, 410);
            [$result,$target,$app] = Crypt::decrypt($blob);
            abort_unless($app === $this->provider->appId(), 400);
            $this->store->save($r->user(), $result, $ids, $target);
            Cache::forget($key);
        });

        $label = $this->provider === $this->pages ? 'Facebook Pages' : ucfirst($this->provider::PLATFORM);

        return redirect('/social')->with('notice', 'Koneksi '.$label.' tersimpan. Publikasi tetap nonaktif.');
    }

    public function verify(Request $r, SocialAccount $account)
    {
        $this->current($account);
        $ok = $this->store->verify($r->user(), $account);

        if ($ok) {
            Inertia::flash('verified', 'Identitas dan izin akun terverifikasi.');

            return redirect('/social');
        }

        return redirect('/social')->with('notice', 'Verifikasi gagal. Periksa izin Meta dan hubungkan ulang jika perlu.');
    }

    public function refresh(Request $r, SocialAccount $account)
    {
        $this->current($account);
        try {
            $lock = Cache::lock('threads-refresh:'.$account->id, 45);
            $acquired = $lock->get();
        } catch (\Predis\CommunicationException) {
            $this->store->event($r->user(), 'refresh_blocked', $account, 'lock_unavailable');
            abort(503, 'Layanan pembaruan akses belum tersedia.');
        }
        if (! $acquired) {
            $this->store->event($r->user(), 'refresh_blocked', $account, 'refresh_busy');
            if ($r->header('X-Inertia')) {
                return redirect('/social')->with('notice', 'Pembaruan akses sedang berjalan.');
            }
            abort(409, 'Pembaruan akses sedang berjalan.');
        }
        try {
            $fresh = $account->fresh();
            abort_unless($fresh, 404);
            $issued = $fresh->capabilities['issued_at'] ?? null;
            if (! is_int($issued) || $issued <= 0 || $issued > now()->subDay()->timestamp) {
                $this->store->event($r->user(), 'refresh_blocked', $fresh, 'too_early');
                if ($r->header('X-Inertia')) {
                    return redirect('/social')->with('notice', 'Akses belum memenuhi syarat pembaruan.');
                }
                abort(409, 'Akses belum memenuhi syarat pembaruan.');
            }
            $ok = $this->store->verify($r->user(), $fresh, true);
        } finally {
            $lock->release();
        }

        return redirect('/social')->with('notice', $ok ? 'Akses Threads diperbarui.' : 'Periksa izin Threads dan hubungkan ulang bila perlu.');
    }

    public function disconnect(Request $r, SocialAccount $account)
    {
        abort_unless($account->platform === $this->provider::PLATFORM, 404);
        $this->store->disconnect($r->user(), $account);
        Cache::forget($this->pending($r));

        return redirect('/social')->with('notice', 'Koneksi lokal diputus. Kelola izin aplikasi di Meta untuk mencabut akses di sana.');
    }
}
