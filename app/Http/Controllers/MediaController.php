<?php

namespace App\Http\Controllers;

use App\Models\PrivateUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', PrivateUpload::class);
        $request->validate(['image' => 'required|file|max:5120|image|mimes:jpg,jpeg,png,webp|dimensions:max_width=6000,max_height=6000'],
            ['image.*' => 'Pilih JPG, PNG, atau WebP maksimal 5 MB dan 6000 piksel per sisi.']);
        $image = $request->file('image');
        $path = $image->store('uploads/'.$request->user()->id, 'local');
        try {
            PrivateUpload::forceCreate([
                'user_id' => $request->user()->id, 'path' => $path,
                'sha256' => hash_file('sha256', $image->getRealPath()),
            ]);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }

        return redirect('/')->with('notice', 'Gambar tersimpan di ruang privat Anda.');
    }

    public function download(PrivateUpload $upload): StreamedResponse
    {
        Gate::authorize('view', $upload);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($upload->path), 404);

        return $disk->download($upload->path, 'gambar-'.$upload->id.'.'.pathinfo($upload->path, PATHINFO_EXTENSION),
            ['X-Content-Type-Options' => 'nosniff']);
    }

    public function preview(PrivateUpload $upload)
    {
        Gate::authorize('view', $upload);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($upload->path), 404);
        return $disk->response($upload->path, null, [
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
