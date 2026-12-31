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
            'unread' => fn () => $request->user()?->can('viewAny', \App\Models\SocialAccount::class)
                ? app(\App\Domain\Social\OAuthAlerts::class)->unread($request->user()->id)->count() : 0,
            'user' => function () use ($request) {
                $user = $request->user();

                return $user ? [
                    ...$user->only('id', 'name', 'email'),
                    'roles' => $user->roles->pluck('name'),
                    'brands' => $user->can('manage-brands'),
                    'manageTeam' => $user->can('viewAny', User::class),
                    'backup' => $user->can('manage-backups'),
                    'system' => $user->can('view-system'),
                    'radar' => $user->can('view-radar'),
                    'activity' => $user->can('view-activity'),
                    'social' => $user->can('viewAny', \App\Models\SocialAccount::class),
                    'upload' => $user->can('create', PrivateUpload::class),
                ] : null;
            },
            'notice' => fn () => $request->session()->get('notice'),
        ];
    }
}
