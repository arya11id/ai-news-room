<?php

namespace App\Http\Controllers;

use App\Services\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

final class ActivityController
{
    private function filters(Request $request): array
    {
        return $request->validate([
            'account' => ['nullable', 'regex:/^[1-9][0-9]{0,17}$/D'],
            'platform' => ['nullable', Rule::in(array_keys(ActivityLog::SOURCES))],
            'status' => ['nullable', Rule::in(array_keys(ActivityLog::STATES))],
            'actor' => ['nullable', 'string', 'regex:/^(system|[1-9][0-9]{0,17})\z/'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ], ['to.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);
    }

    public function index(Request $request, ActivityLog $log)
    {
        $filters = $this->filters($request);
        $page = $log->query($filters)->simplePaginate(25)->appends($filters);

        return Inertia::render('Activity', [
            'entries' => $page->getCollection()->map($log->entry(...))->all(),
            'filters' => $filters, 'sources' => ActivityLog::SOURCES, 'states' => ActivityLog::STATES,
            'actors' => DB::table('users')->orderBy('name')->get(['id', 'name']),
            'previous' => $page->previousPageUrl(), 'next' => $page->nextPageUrl(), 'page' => $page->currentPage(),
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request, ActivityLog $log)
    {
        $filters = $this->filters($request);
        $lastAudit = DB::table('audit_logs')->max('id') ?? 0;
        $query = $log->query($filters)->where(fn ($q) => $q->where('e.origin', 'S')->orWhere('e.id', '<=', $lastAudit));
        ActivityLog::record('activity.export_requested', $request->user()->id);

        return response()->streamDownload(function () use ($query, $log) {
            $file = fopen('php://output', 'wb');
            fputcsv($file, ['Referensi', 'Waktu WIB', 'Sumber', 'Pelaku', 'Aktivitas', 'Objek', 'Status', 'Alasan'], ',', '"', '');
            foreach ($query->cursor() as $row) {
                $entry = $log->entry($row);
                $actor = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $entry['actor']);
                if (preg_match('/^[\s\p{Z}\p{Cf}]*[=+\-@＝＋－＠]/u', $actor)) {
                    $actor = "'".$actor;
                }
                fputcsv($file, [$entry['id'], $entry['time'], $entry['platform'], $actor, $entry['action'],
                    $entry['target'], $entry['label'], $entry['reason']], ',', '"', '');
            }
            fclose($file);
        }, 'aktivitas-'.now('Asia/Jakarta')->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
