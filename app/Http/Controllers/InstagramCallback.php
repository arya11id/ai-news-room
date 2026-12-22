<?php

namespace App\Http\Controllers;

use App\Domain\Social\Providers\Facebook\FacebookPagesProvider;
use App\Domain\Social\Providers\Instagram\InstagramOAuthProvider;
use App\Domain\Social\Providers\Threads\ThreadsOAuthProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

final class InstagramCallback
{
    public function __invoke(Request $request, InstagramOAuthProvider $instagram, ThreadsOAuthProvider $threads, FacebookPagesProvider $pages)
    {
        [$provider, $fragment] = match ($request->path()) {
            'oauth/threads/callback' => [$threads, 'threads_ticket'],
            'oauth/facebook/callback' => [$pages, 'facebook_ticket'],
            default => [$instagram, 'ticket'],
        };
        $prefix = $provider->ticketPrefix();
        $headers = ['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer', 'X-Content-Type-Options' => 'nosniff'];
        $invalid = response('Invalid callback', 400, $headers);
        if ($request->getMethod() !== 'GET' || ! $provider->enabled() || $request->getSchemeAndHttpHost().$request->getPathInfo() !== $provider->redirectUri()) {
            return $invalid;
        }
        if (! RateLimiter::attempt($prefix.'-callback:'.$request->ip(), 60, fn () => true, 60)) {
            return response('Too many requests', 429, $headers);
        }
        $params = $request->query();
        // PHP collapses repeated query keys before Laravel receives the parameters.
        $seen = [];
        foreach (explode('&', (string) $request->server('QUERY_STRING')) as $part) {
            $name = urldecode(explode('=', $part, 2)[0]);
            if (preg_match('/^(state|code|error)(?:\[|\x00)/', $name)) {
                return $invalid;
            }
            if (in_array($name, ['state', 'code', 'error'], true)) {
                if (isset($seen[$name])) {
                    return $invalid;
                }
                $seen[$name] = true;
            }
        }
        if (isset($params['error']) && (isset($params['code']) || ! is_string($params['error']) || blank($params['error']))) {
            return $invalid;
        }
        $state = $params['state'] ?? null;
        $code = isset($params['error']) ? null : ($params['code'] ?? null);
        if (! is_string($state) || ! preg_match('/^[a-f0-9]{64}\z/', $state)
            || (! isset($params['error']) && (! is_string($code) || blank($code) || strlen($code) > 4096))) {
            return $invalid;
        }
        $row = DB::table('social_oauth_sessions')
            ->where('state_hash', hash('sha256', $state))->whereNull('consumed_at')
            ->where('expires_at', '>', now())->where('redirect_uri', $provider->redirectUri())
            ->where('provider_app_id', DB::table('social_provider_apps')->where($provider->registry())->value('id'))->first();
        if (! $row || ! Cache::add($prefix.'-callback-claimed:'.$row->state_hash, true, 600)) {
            return $invalid;
        }
        $ticket = bin2hex(random_bytes(32));
        $key = $prefix.'-ticket:'.hash('sha256', $ticket).':'.$row->user_id.':'.$row->session_hash;
        if (! Cache::add($key, Crypt::encrypt([$state, $code]), 60)) {
            return $invalid;
        }

        return response('', 303, $headers + ['Location' => config('app.url').'/social#'.$fragment.'='.$ticket]);
    }
}
