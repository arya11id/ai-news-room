<?php

namespace Tests\Feature;

use App\Domain\Social\OAuthSessionService;
use App\Models\SocialAccount;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class OAuthStateTest extends TestCase
{
    public function test_mock_callback_is_bound_atomic_and_does_not_persist_plaintext(): void
    {
        config(['social.public_base' => 'https://callback.example.test', 'social.hosts' => ['callback.example.test']]);
        $user = $this->member();
        $provider = DB::table('social_provider_apps')->insertGetId([
            'platform' => 'instagram', 'app_alias' => 'mock', 'config' => '{}', 'review_status' => 'pending',
        ]);
        $service = app(OAuthSessionService::class);
        $uri = 'https://callback.example.test/oauth/instagram/callback';
        $state = $service->start($user, 'session-a', $provider, $uri, 'test-verifier');
        $row = DB::table('social_oauth_sessions')->first();
        $this->assertSame(hash('sha256', $state), $row->state_hash);
        $this->assertStringNotContainsString('test-verifier', $row->pkce_verifier_encrypted);
        $other = $this->member();
        foreach ([[$user, 'session-a', $provider, $uri, 'bad'], [$user, 'session-b', $provider, $uri, $state],
            [$user, 'session-a', $provider + 1, $uri, $state], [$other, 'session-a', $provider, $uri, $state],
            [$user, 'session-a', $provider, $uri.'/', $state]] as $args) {
            $this->reject($service, $args, 400);
        }
        $args = [$user, 'session-a', $provider, $uri, $state];
        $this->assertSame('test-verifier', $service->consume(...$args));
        $this->reject($service, $args, 400);
        $args[4] = $service->start($user, 'session-a', $provider, $uri);
        $this->travel(11)->minutes();
        $this->reject($service, $args, 410);
        $this->assertDatabaseCount('social_accounts', 0);
        $this->assertDatabaseCount('social_auth_grants', 0);
        $this->assertNull(DB::table('social_oauth_sessions')->where('id', $row->id)->value('pkce_verifier_encrypted'));
    }

    public function test_token_casts_are_hidden_encrypted_and_accounts_unique(): void
    {
        $id = DB::table('social_provider_apps')->insertGetId([
            'platform' => 'threads', 'app_alias' => 'mock', 'config' => '{}', 'review_status' => 'pending',
        ]);
        $value = Str::random(40);
        $fields = ['provider_app_id' => $id, 'platform' => 'threads', 'platform_account_id' => 'fixture',
            'scopes' => [], 'capabilities' => [], 'connection_status' => 'connected_limited',
            'access_token_encrypted' => $value, 'refresh_token_encrypted' => $value];
        $account = SocialAccount::forceCreate($fields);
        $this->assertSame($value, $account->fresh()->access_token_encrypted);
        $this->assertStringNotContainsString($value, $account->toJson());
        $this->assertStringNotContainsString($value, json_encode(DB::table('social_accounts')->first()));
        $this->expectException(UniqueConstraintViolationException::class);
        SocialAccount::forceCreate($fields);
    }

    private function reject(OAuthSessionService $service, array $args, int $status): void
    {
        try {
            $service->consume(...$args);
            $this->fail('Unexpected state acceptance');
        } catch (HttpExceptionInterface $error) {
            $this->assertSame($status, $error->getStatusCode());
        }
    }
}
