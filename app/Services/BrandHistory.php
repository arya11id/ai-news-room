<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class BrandHistory
{
    public const SLOTS = ['logo', 'onLight', 'onDark'];
    public const LIVE = '~^brand-logos/[a-zA-Z0-9]+\.(png|jpg|jpeg|webp)$~D';
    public const COPY = '~^brand-history/[a-f0-9]{64}\.(png|jpg|jpeg|webp)$~D';
    public const FIELDS = ['name','handle','primary','accent','font','template','voice','audience','kit'];

    public static function profile(object $row): array
    {
        $s = json_decode($row->settings, true);
        return [
            'name' => $row->name, 'handle' => $row->handle, 'primary' => $row->primary_color ?? '#162030',
            'accent' => $row->accent_color ?? '#E4FF42', 'font' => $s['font'] ?? 'Anton',
            'template' => $s['template'] ?? 'headline', 'voice' => $s['voice'] ?? '',
            'audience' => $s['audience'] ?? '', 'kit' => $s['kit'] ?? BrandKit::defaults(),
        ];
    }

    public static function digest(string $path, bool $copy = false): ?string
    {
        if (! preg_match($copy ? self::COPY : self::LIVE, $path)) {
            return null;
        }
        $disk = Storage::disk('local');
        $root = realpath($disk->path(''));
        $file = realpath($disk->path($path));
        if (! $root || ! $file || $file !== $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path)
            || ! is_file($file) || ! is_readable($file)) {
            return null;
        }
        return hash_file('sha256', $file) ?: null;
    }

    public static function inspect(array $settings): array
    {
        $result = [];
        foreach (self::SLOTS as $slot) {
            $path = $settings[$slot] ?? null;
            $hash = $path ? self::digest($path) : null;
            $expected = $settings['checksums'][$slot] ?? null;
            $result[$slot] = match (true) {
                ! $path => 'empty', ! $hash => 'missing', ! $expected => 'unverified',
                hash_equals($expected, $hash) => 'ok', default => 'damaged',
            };
        }
        return $result;
    }

    public static function versions(): array
    {
        $groups = [];
        foreach (DB::table('app_settings')->where('key','like','brand.version.%')->orderByDesc('id')
            ->select('key', 'created_at', 'value->profile->name as name', 'value->source as source', 'value->changes as changes')->get() as $row) {
            [, , $id, $version] = explode('.', $row->key);
            $groups[$id][] = ['version' => (int) $version, 'name' => $row->name, 'source' => $row->source,
                'changes' => json_decode($row->changes ?? '[]', true),
                'date' => \Illuminate\Support\Carbon::parse($row->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB'];
        }
        return $groups;
    }

    public static function capture(object $row, int $actor, ?int $source = null): void
    {
        $s = json_decode($row->settings, true);
        $key = 'brand.version.'.$row->id.'.'.($s['version'] ?? 0);
        if (DB::table('app_settings')->where('key',$key)->exists()) {
            return;
        }
        $disk = Storage::disk('local');
        $assets = [];
        foreach (self::SLOTS as $slot) {
            if (empty($s[$slot])) {
                continue;
            }
            $hash = self::digest($s[$slot]);
            if (! $hash || $hash !== ($s['checksums'][$slot] ?? $hash)) {
                self::invalid();
            }
            $copy = 'brand-history/'.$hash.'.'.pathinfo($s[$slot], PATHINFO_EXTENSION);
            if (! $disk->exists($copy) && ! $disk->copy($s[$slot], $copy)) {
                self::invalid();
            }
            if ($hash !== self::digest($copy, true)) {
                self::invalid();
            }
            $assets[$slot] = ['path' => $copy, 'sha256' => $hash];
        }
        $prior = DB::table('app_settings')->where('key','like','brand.version.'.$row->id.'.%')->orderByDesc('id')->value('value');
        $before = json_decode($prior ?? '{}', true);
        $profile = self::profile($row);
        $changes = [];
        foreach (['name' => 'Nama', 'handle' => 'Handle', 'primary' => 'Warna utama', 'accent' => 'Aksen',
            'font' => 'Huruf', 'template' => 'Tata letak', 'voice' => 'Gaya bahasa', 'audience' => 'Pembaca',
            'kit.palette' => 'Palet', 'kit.rules' => 'Aturan', 'kit.blocked' => 'Kata terlarang', 'kit.cta' => 'CTA'] as $field => $label) {
            if (data_get($profile, $field) != data_get($before['profile'] ?? [], $field)) {
                $changes[] = $label;
            }
        }
        foreach (['logo' => 'Logo utama', 'onLight' => 'Logo latar terang', 'onDark' => 'Logo latar gelap'] as $slot => $label) {
            if (($before['assets'][$slot] ?? null) != ($assets[$slot] ?? null)) {
                $changes[] = $label;
            }
        }
        $changes = ! $prior ? ['Salinan awal'] : ($changes ?: ['Identitas dan logo tetap']);
        $snapshot = compact('profile', 'assets', 'source', 'changes');
        DB::table('app_settings')->insert(['key' => $key, 'value' => json_encode($snapshot, JSON_THROW_ON_ERROR),
            'updated_by' => $actor, 'created_at' => $row->updated_at ?? now(), 'updated_at' => now()]);
    }

    private static function recoverFromBackup(string $path, string $hash): void
    {
        if (! preg_match(self::COPY, $path) || pathinfo($path, PATHINFO_FILENAME) !== $hash
            || ! class_exists(\ZipArchive::class)) {
            self::invalid();
        }
        $disk = Storage::disk('local');
        $password = bin2hex(hash_hkdf('sha256', app('encrypter')->getKey(), 32, 'newsroom-local-backup-v1'));
        $archives = collect($disk->files('backups'))->filter(fn ($file) =>
            preg_match('~^backups/newsroom-\d{8}-\d{6}-[a-f0-9]{20}\.zip$~D', $file))->sortDesc();
        foreach ($archives as $file) {
            $absolute = $disk->path($file);
            if (realpath($absolute) !== realpath($disk->path('')).DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $file)) {
                continue;
            }
            $zip = new \ZipArchive;
            if ($zip->open($absolute, \ZipArchive::RDONLY) !== true) {
                continue;
            }
            try {
                $zip->setPassword($password);
                $manifest = json_decode(self::entry($zip, 'brands/manifest.json', 8388608) ?? '', true, 4);
                if (! is_array($manifest) || ($manifest[$path] ?? null) !== $hash) {
                    continue;
                }
                $index = array_search($path, array_keys($manifest), true);
                $bytes = self::entry($zip, 'brands/'.$index, 2097152);
                if ($bytes !== null && hash_equals($hash, hash('sha256', $bytes))) {
                    $disk->makeDirectory('brand-history');
                    $dir = realpath($disk->path('brand-history'));
                    if ($dir !== realpath($disk->path('')).DIRECTORY_SEPARATOR.'brand-history'
                        || is_link($disk->path($path)) || ! $disk->put($path, $bytes)) {
                        self::invalid();
                    }
                    return;
                }
            } finally {
                $zip->close();
            }
        }
        self::invalid();
    }

    private static function entry(\ZipArchive $zip, string $key, int $max): ?string
    {
        $stat = $zip->statName($key);
        if (! $stat || $stat['encryption_method'] !== \ZipArchive::EM_AES_256 || $stat['size'] > $max) {
            return null;
        }
        $bytes = @$zip->getFromName($key, $max + 1);
        return is_string($bytes) && strlen($bytes) === $stat['size'] ? $bytes : null;
    }

    public static function copyAsset(array $asset): string
    {
        $path = $asset['path'];
        if (! hash_equals($asset['sha256'], self::digest($path, true) ?? '')) {
            self::recoverFromBackup($path, $asset['sha256']);
        }
        $target = 'brand-logos/'.bin2hex(random_bytes(20)).'.'.pathinfo($path, PATHINFO_EXTENSION);
        if (! Storage::disk('local')->copy($path, $target) || self::digest($target) !== $asset['sha256']) {
            Storage::disk('local')->delete($target);
            self::invalid();
        }
        return $target;
    }

    public static function invalid(): never
    {
        throw ValidationException::withMessages(['assets' => 'Logo hilang atau isinya berubah. Periksa integritas atau pilih salinan lain.']);
    }
}
