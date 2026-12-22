<?php

namespace App\Http\Controllers;

use App\Domain\Social\OAuthAlerts;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class NotificationController
{
    public function index(Request $request, OAuthAlerts $alerts)
    {
        $history = $alerts->history($request->user()->id);
        $through = (clone $history)->max('a.id');
        $items = $history->orderByRaw('a.resolved_at is null desc')->orderByDesc('a.id')->simplePaginate(20);
        foreach ($items as $item) {
            foreach (['created_at', 'resolved_at', 'read_at'] as $field) {
                if ($item->{$field} !== null) {
                    $item->{$field} = Carbon::parse($item->{$field})->toISOString();
                }
            }
        }

        return Inertia::render('Notifications', [
            'items' => $items->items(), 'through' => $through,
            'next' => $items->nextPageUrl(), 'previous' => $items->previousPageUrl(),
        ]);
    }

    public function count(Request $request, OAuthAlerts $alerts)
    {
        return response()->json(['unread' => $alerts->unread($request->user()->id)->count()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, OAuthAlerts $alerts, ?int $alert = null)
    {
        $user = $request->user()->id;
        $query = $alerts->history($user);
        if ($alert !== null) {
            abort_unless($query->where('a.id', $alert)->exists(), 404);
        } else {
            $data = $request->validate(['through' => ['required', 'integer', 'min:1']]);
            $query->where('a.id', '<=', $data['through']);
        }
        $query->whereNull('r.read_at')->select('a.id')
            ->chunkById(250, function ($rows) use ($user) {
                DB::table('oauth_alert_reads')->insertOrIgnore($rows->map(fn ($row) => [
                    'user_id' => $user, 'alert_id' => $row->id, 'read_at' => now(),
                ])->all());
            }, 'a.id', 'id');

        return back();
    }
}
