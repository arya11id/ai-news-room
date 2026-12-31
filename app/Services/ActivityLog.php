<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class ActivityLog
{
    public const SOURCES = [
        'editorial' => 'Seleksi editorial',
        'rss' => 'Sumber RSS',
        'diagnostic' => 'Diagnostik',
        'brand' => 'Profil brand',
        'instagram' => 'Instagram', 'threads' => 'Threads', 'facebook_page' => 'Facebook Pages',
        'team' => 'Tim', 'backup' => 'Cadangan', 'session' => 'Sesi', 'activity' => 'Log aktivitas',
    ];

    public const STATES = [
        'success' => 'Berhasil', 'failed' => 'Gagal', 'blocked' => 'Diblokir',
        'started' => 'Dimulai', 'cancelled' => 'Dibatalkan',
    ];

    private const EVENTS = [
        'editorial.selected' => ['Berita dipilih', 'success'],
        'editorial.queued' => ['Kandidat masuk antrean', 'started'],
        'editorial.ready_for_g4' => ['Kandidat siap untuk G4', 'success'],
        'editorial.failed' => ['Persiapan kandidat gagal', 'failed'],
        'editorial.cancelled' => ['Pilihan dibatalkan', 'cancelled'],
        'rss.created' => ['Sumber RSS ditambahkan', 'success'],
        'rss.updated' => ['Sumber RSS diperbarui', 'success'],
        'rss.deleted' => ['Sumber RSS dihapus', 'success'],
        'rss.retested' => ['Uji ulang RSS berhasil', 'success'],
        'rss.failed' => ['Uji ulang RSS gagal', 'failed'],
        'diagnostic.success' => ['Uji integrasi berhasil', 'success'],
        'diagnostic.failed' => ['Uji integrasi gagal', 'failed'],
        'brand_linked' => ['Akun ditautkan ke brand', 'success'],
        'brand_unlinked' => ['Tautan brand dilepas', 'success'],
        'brand.imported' => ['Konfigurasi brand diimpor', 'success'],
        'brand.exported' => ['Konfigurasi brand diekspor', 'success'],
        'brand.restored' => ['Versi brand dipulihkan', 'success'],
        'brand.created' => ['Profil brand dibuat', 'success'],
        'brand.updated' => ['Profil brand diperbarui', 'success'],
        'preferences_updated' => ['Alias dan grup disimpan', 'success'],
        'primary_selected' => ['Akun utama dipilih', 'success'],
        'primary_removed' => ['Status akun utama dilepas', 'success'],
        'oauth_started' => ['Otorisasi dimulai', 'started'],
        'cancelled' => ['Otorisasi dibatalkan', 'cancelled'],
        'oauth_failed' => ['Otorisasi gagal', 'failed'],
        'connected' => ['Akun terhubung', 'success'],
        'reconnected' => ['Akun dihubungkan ulang', 'success'],
        'disconnected' => ['Koneksi lokal diputus', 'success'],
        'verified' => ['Akun terverifikasi', 'success'],
        'verify_failed' => ['Verifikasi gagal', 'failed'],
        'refreshed' => ['Akses diperbarui', 'success'],
        'refresh_failed' => ['Pembaruan akses gagal', 'failed'],
        'refresh_blocked' => ['Pembaruan akses diblokir', 'blocked'],
        'team.invited' => ['Undangan dibuat', 'success'],
        'team.joined' => ['Anggota bergabung', 'success'],
        'team.reset_requested' => ['Tautan reset dibuat', 'success'],
        'team.password_changed' => ['Kata sandi diubah', 'success'],
        'team.role_changed' => ['Peran diubah', 'success'],
        'team.enabled' => ['Anggota diaktifkan', 'success'],
        'team.disabled' => ['Anggota dinonaktifkan', 'success'],
        'backup.completed' => ['Cadangan selesai', 'success'],
        'backup.failed' => ['Pencadangan gagal', 'failed'],
        'backup.scheduled' => ['Jadwal cadangan disimpan', 'success'],
        'backup.disabled' => ['Jadwal cadangan dinonaktifkan', 'success'],
        'session.login' => ['Masuk ke aplikasi', 'success'],
        'session.logout' => ['Keluar dari aplikasi', 'success'],
        'activity.export_requested' => ['Ekspor CSV diminta', 'started'],
    ];

    private const REASONS = [
        'refresh_busy' => 'Pembaruan lain sedang berjalan.',
        'too_early' => 'Token belum berusia 24 jam atau waktu penerbitannya belum diketahui.',
        'unavailable' => 'Layanan platform tidak merespons dengan benar.',
        'invalid_token' => 'Akses tidak valid atau telah dicabut.',
        'expired' => 'Akses kedaluwarsa.',
        'missing_permissions' => 'Izin tidak mencukupi.',
        'identity_changed' => 'Identitas akun tidak cocok.',
        'invalid_identity' => 'Identitas tidak dapat diverifikasi.',
        'decrypt_failed' => 'Kredensial tidak dapat dibaca.',
        'no_match' => 'Tidak ada akun yang sesuai.',
        'pagination' => 'Daftar akun belum dapat diambil seluruhnya.',
        'lock_unavailable' => 'Layanan penguncian tidak tersedia.',
    ];

    public static function record(string $action, int $actor): void
    {
        DB::table('audit_logs')->insert(['action' => $action, 'actor_id' => $actor, 'created_at' => now(), 'payload' => '{}']);
    }

    public function query(array $filter = []): Builder
    {
        $social = DB::table('social_connection_events')
            ->selectRaw("id, created_at, user_id as actor_id, event_type as action, metadata->>'platform' as platform,
                social_account_id as target, error_code as reason, 'S' as origin");
        $audit = DB::table('audit_logs')
            ->selectRaw("id, created_at, actor_id, action, split_part(action, '.', 1) as platform,
                subject_id as target, null::text as reason, 'A' as origin");
        $query = DB::query()->fromSub($social->unionAll($audit), 'e')
            ->leftJoin('users as u', 'u.id', '=', 'e.actor_id')
            ->select('e.*', 'u.name as actor_name')
            ->whereNotNull('e.created_at')
            ->whereIn('e.platform', array_keys(self::SOURCES))
            ->whereIn('e.action', array_keys(self::EVENTS));
        if ($filter['account'] ?? null) {
            $query->where('e.origin', 'S')->where('e.target', $filter['account']);
        }
        if ($filter['platform'] ?? null) {
            $query->where('e.platform', $filter['platform']);
        }
        if ($filter['actor'] ?? null) {
            $filter['actor'] === 'system' ? $query->whereNull('e.actor_id') : $query->where('e.actor_id', $filter['actor']);
        }
        if ($filter['status'] ?? null) {
            $query->whereIn('e.action', array_keys(array_filter(self::EVENTS, fn ($event) => $event[1] === $filter['status'])));
        }
        if ($filter['from'] ?? null) {
            $query->where('e.created_at', '>=', Carbon::parse($filter['from'], 'Asia/Jakarta')->utc());
        }
        if ($filter['to'] ?? null) {
            $query->where('e.created_at', '<', Carbon::parse($filter['to'], 'Asia/Jakarta')->addDay()->utc());
        }

        return $query->orderByDesc('e.created_at')->orderByDesc('e.origin')->orderByDesc('e.id');
    }

    public function entry(object $row): array
    {
        [$action,$status] = self::EVENTS[$row->action];
        $actor = $row->actor_id ? ($row->actor_name ?? 'Pengguna').' (#'.$row->actor_id.')' : 'Sistem';
        $target = match (true) {
            ! $row->target => null,
            $row->platform === 'diagnostic' => 'Akun #'.$row->target,
            $row->platform === 'editorial' => 'Kandidat #'.$row->target,
            $row->platform === 'rss' => 'Sumber #'.$row->target,
            $row->platform === 'brand' => 'Brand #'.$row->target,
            $row->origin === 'S' => 'Akun #'.$row->target,
            $row->action === 'team.invited' || $row->action === 'team.joined' => 'Undangan #'.$row->target,
            default => 'Pengguna #'.$row->target,
        };

        return [
            'id' => $row->origin.'-'.$row->id,
            'time' => Carbon::parse($row->created_at, 'UTC')->setTimezone('Asia/Jakarta')->toDateTimeString(),
            'platform' => self::SOURCES[$row->platform], 'actor' => $actor, 'action' => $action,
            'target' => $target, 'status' => $status, 'label' => self::STATES[$status],
            'reason' => $row->reason ? (self::REASONS[$row->reason] ?? 'Detail teknis disembunyikan.') : null,
        ];
    }
}
