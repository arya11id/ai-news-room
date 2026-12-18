<?php

namespace App\Http\Middleware;

use App\Models\PrivateUpload;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function share(Request $request): array
    {
        Inertia::encryptHistory();

        return [
            ...parent::share($request),
            'user' => function () use ($request) {
                $user = $request->user();

                return $user ? [
                    ...$user->only('id', 'name', 'email'),
                    'roles' => $user->roles->pluck('name'),
                    'manageTeam' => $user->can('viewAny', User::class),
                    'upload' => $user->can('create', PrivateUpload::class),
                ] : null;
            },
            'notice' => fn () => $request->session()->get('notice'),
        ];
    }
}
