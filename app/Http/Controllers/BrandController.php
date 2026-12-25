<?php

namespace App\Http\Controllers;

use App\Domain\Social\AccountDirectory;
use App\Services\BrandKit;
use App\Services\BrandHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

final class BrandController
{
    private const LOGOS = ['logo' => 'removeLogo', 'onLight' => 'removeLight', 'onDark' => 'removeDark'];
    private const PATH = '~^brand-logos/[a-zA-Z0-9]+\.(png|jpg|jpeg|webp)$~D';

    public function index(AccountDirectory $directory)
    {
        $versions = BrandHistory::versions();
        $brands = DB::table('brand_profiles')->orderByDesc('is_active')->orderBy('name')->get()->map(function ($row) use ($versions) {
            $s = json_decode($row->settings, true);
            return [
                'versions' => $versions[$row->id] ?? [],
                'id' => $row->id, 'name' => $row->name, 'handle' => $row->handle ?? '',
                'primary' => $row->primary_color ?? '#162030', 'accent' => $row->accent_color ?? '#E4FF42',
                'active' => $row->is_active, 'version' => $s['version'] ?? 0,
                'kit' => $s['kit'] ?? BrandKit::defaults(),
                'lightUrl' => empty($s['onLight']) ? null : '/brands/'.$row->id.'/logo?variant=onLight&v='.($s['version'] ?? 0),
                'darkUrl' => empty($s['onDark']) ? null : '/brands/'.$row->id.'/logo?variant=onDark&v='.($s['version'] ?? 0),
                'logoUrl' => empty($s['logo']) ? null : '/brands/'.$row->id.'/logo?v='.($s['version'] ?? 0),
                'accounts' => $s['accounts'] ?? [], 'voice' => $s['voice'] ?? '', 'audience' => $s['audience'] ?? '',
                'font' => $s['font'] ?? 'Anton', 'template' => $s['template'] ?? 'headline',
            ];
        });
        $accounts = collect($directory->accounts())->map(fn ($a) => array_intersect_key($a,
            array_flip(['id', 'username', 'alias', 'platform', 'previousLogin', 'status', 'brand'])));
        return Inertia::render('Brands', compact('brands', 'accounts'))
            ->toResponse(request())->header('Cache-Control', 'private, no-store');
    }

    public function logo(int $brand)
    {
        $variant = request()->query('variant', 'logo');
        abort_unless(is_string($variant) && isset(self::LOGOS[$variant]), 404);
        $settings = json_decode(DB::table('brand_profiles')->where('id',$brand)->value('settings') ?? '{}', true);
        $path = $settings[$variant] ?? null;
        abort_unless(in_array(BrandHistory::inspect($settings)[$variant], ['ok','unverified'], true), 404);
        abort_unless(is_string($path) && preg_match(self::PATH, $path)
            && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function integrity(int $brand)
    {
        $row = DB::table('brand_profiles')->find($brand);
        abort_unless($row, 404);
        return response()->json(BrandHistory::inspect(json_decode($row->settings, true)))
            ->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $r, int $brand)
    {
        $row = DB::table('brand_profiles')->find($brand);
        abort_unless($row, 404);
        $this->audit($r, $brand, 'brand.exported');
        return response()->json(['format' => 'newsroom-brand-v1', 'profile' => BrandHistory::profile($row)])
            ->header('Cache-Control', 'private, no-store')
            ->header('Content-Disposition', 'attachment; filename="brand-'.$brand.'.json"');
    }

    public function import(Request $r, AccountDirectory $directory)
    {
        $r->validate(['config' => 'required|file|max:128', 'copyName' => 'required|string|max:80']);
        abort_unless(array_keys($r->allFiles()) === ['config'], 422);
        $payload = json_decode($r->file('config')->get(), true, 16);
        $profile = $payload['profile'] ?? null;
        if (! is_array($profile) || ($payload['format'] ?? '') !== 'newsroom-brand-v1'
            || array_diff(array_keys($payload), ['format', 'profile'])
            || array_diff(array_keys($profile), BrandHistory::FIELDS)
            || array_diff(BrandHistory::FIELDS, array_keys($profile)) || ! is_array($profile['kit'])) {
            throw ValidationException::withMessages(['config' => 'Gunakan berkas JSON dari Ekspor konfigurasi.']);
        }
        $profile['name'] = trim($r->input('copyName'));
        $r->files->replace([]);
        $r->query->replace([]);
        $r->replace($profile + ['accounts' => [], 'active' => false]);
        return $this->save($r, $directory, null, null, true);
    }

    public function restore(Request $r, AccountDirectory $directory, int $brand, int $revision)
    {
        abort_if($r->allFiles(), 422);
        $r->validate(['version' => 'required|integer|min:0']);
        $row = DB::table('brand_profiles')->find($brand);
        $raw = DB::table('app_settings')->where('key',"brand.version.$brand.$revision")->value('value');
        abort_unless($row && $raw, 404);
        $snapshot = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        $settings = json_decode($row->settings, true);
        $version = $r->integer('version');
        $r->files->replace([]);
        $r->query->replace([]);
        $r->replace($snapshot['profile'] + ['accounts' => $settings['accounts'] ?? [], 'active' => $row->is_active, 'version' => $version]);
        return $this->save($r, $directory, $brand, ['version' => $revision, 'assets' => $snapshot['assets']]);
    }

    private function audit(Request $r, int $id, string $action): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $r->user()->id, 'subject_id' => $id,
            'action' => $action, 'subject_type' => 'brand', 'created_at' => now(), 'payload' => '{}']);
    }

    public function save(Request $r, AccountDirectory $directory, ?int $brand = null, ?array $restore = null, bool $import = false)
    {
        if (is_string($r->input('accounts'))) {
            $r->merge(['accounts' => json_decode($r->input('accounts'), true)]);
        }
        $color = ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'];
        if (is_string($r->input('kit'))) {
            $r->merge(['kit' => json_decode($r->input('kit'), true)]);
        }
        $files = array_fill_keys(array_keys(self::LOGOS), 'nullable|file|max:2048|image|mimes:png,jpg,jpeg,webp|dimensions:max_width=3000,max_height=3000');
        $v = $r->validate($files + BrandKit::rules() + [
            'name' => ['required','string','max:80','not_regex:/[\p{Cc}\p{Cf}]/u'],
            'handle' => ['nullable','string','regex:/^@?[a-zA-Z0-9._-]{1,64}$/D'],
            'primary' => $color, 'accent' => $color,
            'font' => 'required|in:Anton,DM Sans', 'template' => 'required|in:headline,brief',
            'voice' => 'nullable|string|max:600', 'audience' => 'nullable|string|max:200',
            'removeLogo' => 'sometimes|boolean', 'removeLight' => 'sometimes|boolean',
            'removeDark' => 'sometimes|boolean', 'active' => 'required|boolean',
            'accounts' => 'present|array|list|max:500', 'accounts.*' => 'integer|min:1|distinct',
            'version' => $brand !== null ? 'required|integer|min:0' : 'nullable|integer',
        ], [
            'name.*' => 'Isi nama media hingga 80 karakter.',
            'handle.*' => 'Gunakan huruf, angka, titik, garis bawah atau tanda hubung.',
            'onLight.*' => 'Logo latar terang harus berupa PNG, JPG atau WebP hingga 2 MB dan 3000 piksel per sisi.',
            'onDark.*' => 'Logo latar gelap harus berupa PNG, JPG atau WebP hingga 2 MB dan 3000 piksel per sisi.',
            'kit.palette.*.*' => 'Gunakan kode warna enam digit yang berbeda.',
            'kit.palette.max' => 'Gunakan hingga enam warna tambahan.',
            'kit.cta.*.*' => 'Gunakan ajakan hingga 240 karakter tanpa karakter tersembunyi.',
            'kit.rules.max' => 'Batasi aturan penulisan hingga 2000 karakter.',
            'kit.blocked.max' => 'Batasi daftar kata hingga 3000 karakter.',
            'logo.*' => 'Pilih PNG, JPG atau WebP hingga 2 MB dan 3000 piksel per sisi.',
            'primary.*' => 'Gunakan kode warna enam digit.', 'accent.*' => 'Gunakan kode warna enam digit.',
        ]);
        $ids = array_map('intval', $v['accounts']);
        if (isset($v['kit'])) {
            $v['kit'] = BrandKit::normalize($v['kit']);
        }
        $new = [];
        try {
            DB::transaction(function () use ($r, $v, $directory, $brand, $ids, &$new, $restore, $import) {
                DB::selectOne("select pg_advisory_xact_lock(hashtext('newsroom.brands'))");
                $row = $brand === null ? null : DB::table('brand_profiles')->where('id', $brand)->lockForUpdate()->first();
                abort_if($brand !== null && ! $row, 404);
                $settings = json_decode($row->settings ?? '{}', true);
                $version = $settings['version'] ?? 0;
                if ($row && (int) $v['version'] !== $version) {
                    throw ValidationException::withMessages(['version' => 'Profil sudah berubah. Muat ulang sebelum menyimpan.']);
                }
                if (DB::table('brand_profiles')->where('id', '!=', $brand ?? 0)->whereRaw('lower(name) = lower(?)', [$v['name']])->exists()) {
                    throw ValidationException::withMessages(['name' => 'Nama media sudah digunakan.']);
                }
                $previous = $settings['accounts'] ?? [];
                $added = array_diff($ids, $previous);
                $removed = array_diff($previous, $ids);
                $changed = DB::table('social_accounts')->whereIn('id', array_merge($added, $removed))
                    ->orderBy('id')->lockForUpdate()->get(['id', 'platform']);
                if ($added) {
                    $accounts = collect($directory->accounts())->keyBy('id');
                    foreach ($added as $id) {
                        $a = $accounts->get($id);
                        if (! $a || $a['previousLogin'] || $a['brand'] !== null || ! str_starts_with($a['status'], 'connected_')) {
                            throw ValidationException::withMessages(['accounts' => 'Pilih akun terhubung yang belum tertaut ke brand lain.']);
                        }
                    }
                }
                if ($row && ! array_intersect(['missing','damaged'], BrandHistory::inspect($settings))) {
                    BrandHistory::capture($row, $r->user()->id);
                }
                $retired = [];
                foreach (self::LOGOS as $slot => $remove) {
                    $old = $settings[$slot] ?? null;
                    if ($restore !== null) {
                        $settings[$slot] = isset($restore['assets'][$slot])
                            ? $new[$slot] = BrandHistory::copyAsset($restore['assets'][$slot]) : null;
                    } elseif ($r->hasFile($slot)) {
                        $path = $r->file($slot)->store('brand-logos', 'local');
                        abort_unless($path, 500);
                        $settings[$slot] = $new[$slot] = $path;
                    } elseif ($r->boolean($remove)) {
                        $settings[$slot] = null;
                    } else {
                        continue;
                    }
                    if (is_string($old) && preg_match(self::PATH, $old)) {
                        $retired[] = $old;
                    }
                }
                $checksums = [];
                foreach (BrandHistory::SLOTS as $slot) {
                    if (! empty($settings[$slot])) {
                        $hash = BrandHistory::digest($settings[$slot]);
                        if (! $hash || (! isset($new[$slot]) && ($settings['checksums'][$slot] ?? $hash) !== $hash)) {
                            BrandHistory::invalid();
                        }
                        $checksums[$slot] = $hash;
                    }
                }
                $settings = array_replace($settings, [
                    'checksums' => $checksums,
                    'version' => $version + 1, 'accounts' => $ids, 'voice' => $v['voice'] ?? '',
                    'audience' => $v['audience'] ?? '', 'font' => $v['font'], 'template' => $v['template'],
                    'kit' => $v['kit'] ?? $settings['kit'] ?? BrandKit::defaults(),
                ]);
                $values = ['name' => $v['name'], 'handle' => ! filled($v['handle'] ?? null) ? null : '@'.ltrim($v['handle'], '@'),
                    'primary_color' => strtoupper($v['primary']), 'accent_color' => strtoupper($v['accent']),
                    'settings' => json_encode($settings, JSON_THROW_ON_ERROR), 'is_active' => $r->boolean('active'), 'updated_at' => now()];
                if ($row) {
                    DB::table('brand_profiles')->where('id', $brand)->update($values);
                } else {
                    $brand = DB::table('brand_profiles')->insertGetId($values + ['created_at' => now()]);
                }
                foreach ($changed as $account) {
                    DB::table('social_connection_events')->insert([
                        'social_account_id' => $account->id, 'user_id' => $r->user()->id,
                        'event_type' => in_array($account->id, $added, true) ? 'brand_linked' : 'brand_unlinked',
                        'metadata' => json_encode(['platform' => $account->platform, 'brand_id' => $brand]),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                BrandHistory::capture(DB::table('brand_profiles')->find($brand), $r->user()->id, $restore['version'] ?? null);
                $this->audit($r, $brand, match (true) {
                    $import => 'brand.imported', $restore !== null => 'brand.restored',
                    (bool) $row => 'brand.updated', default => 'brand.created',
                });
                $retired = array_values(array_diff($retired, array_intersect_key($settings, self::LOGOS)));
                if ($retired) {
                    DB::afterCommit(fn () => Storage::disk('local')->delete($retired));
                }
            });
        } catch (\Throwable $error) {
            foreach ($new as $slot => $path) {
                if (! DB::table('brand_profiles')->where('settings->'.$slot, $path)->exists()) {
                    Storage::disk('local')->delete($path);
                }
            }
            throw $error;
        }

        return redirect('/brands')->with('notice', $import ? 'Salinan nonaktif dibuat.' :
            ($restore ? 'Versi dipulihkan sebagai versi baru.' : 'Profil brand disimpan.'));
    }
}
