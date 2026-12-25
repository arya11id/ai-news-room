<?php

namespace App\Http\Controllers;

use App\Domain\Social\AccountDirectory;
use App\Models\PrivateUpload;
use App\Models\SocialAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

final class MediaTrialController extends Controller
{
    public function index(Request $request, AccountDirectory $directory)
    {
        Gate::authorize('create', PrivateUpload::class);
        Gate::authorize('viewAny', SocialAccount::class);

        return Inertia::render('MediaTrial', [
            'uploads' => PrivateUpload::where('user_id', $request->user()->id)
                ->latest('id')->limit(30)->get(['id', 'created_at']),
            'accounts' => collect($directory->accounts())
                ->reject(fn ($a) => $a['previousLogin'] || $a['status'] === 'disconnected')
                ->map(fn ($a) => array_intersect_key($a, array_flip([
                    'id', 'platform', 'username', 'alias', 'status', 'publication', 'abilities',
                ])))->values()->all(),
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function check(Request $request, AccountDirectory $directory)
    {
        Gate::authorize('create', PrivateUpload::class);
        Gate::authorize('viewAny', SocialAccount::class);
        $data = $request->validate([
            'upload' => ['required', 'integer', 'min:1'],
            'accounts' => ['required', 'array', 'min:1', 'max:3'],
            'accounts.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);
        $upload = PrivateUpload::where('user_id', $request->user()->id)->findOrFail($data['upload']);
        Gate::authorize('view', $upload);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($upload->path), 404);
        $image = @getimagesize($disk->path($upload->path));
        if (! $image || ! in_array($image['mime'] ?? null, ['image/jpeg', 'image/png'], true)) {
            throw ValidationException::withMessages(['upload' => 'Gunakan JPG atau PNG untuk uji media.']);
        }
        $available = collect($directory->accounts())->keyBy('id');
        $platforms = [];
        $results = [];
        foreach ($data['accounts'] as $id) {
            $account = $available->get($id);
            abort_unless($account && ! $account['previousLogin'] && $account['status'] !== 'disconnected' && in_array($account['platform'],
                ['instagram', 'threads', 'facebook_page'], true), 404);
            if (isset($platforms[$account['platform']])) {
                throw ValidationException::withMessages(['accounts' => 'Pilih maksimal satu akun per platform.']);
            }
            $platforms[$account['platform']] = true;
            $results[] = [
                'id' => $id, 'platform' => $account['platform'],
                'status' => $account['publication'],
                'permission' => $account['abilities']['publishPermission'],
            ];
        }

        return response()->json([
            'image' => ['width' => $image[0], 'height' => $image[1], 'mime' => $image['mime']],
            'accounts' => $results,
            'message' => 'Pemeriksaan lokal selesai. Belum ada media yang dikirim ke platform.',
        ])->header('Cache-Control', 'private, no-store');
    }
}
