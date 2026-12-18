<?php

namespace Tests\Feature;

use App\Domain\Social\SocialOAuthManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\Fakes\FakeOAuthProvider;
use Tests\TestCase;

class MockProviderTest extends TestCase
{
    public function test_offline_callback_consumes_state_even_on_cancel_and_pkce_mismatch(): void
    {
        Http::fake();
        config(['social.public_base' => 'https://callback.example.test', 'social.hosts' => ['callback.example.test']]);
        $actor = $this->member();
        $id = DB::table('social_provider_apps')->insertGetId([
            'platform' => 'instagram', 'app_alias' => 'mock', 'config' => '{}', 'review_status' => 'pending',
        ]);
        $manager = app(SocialOAuthManager::class);
        foreach ([true, false] as $pkce) {
            $provider = new FakeOAuthProvider($id, $pkce);
            $begin = function () use ($manager, $provider, $actor, $pkce) {
                $url = $manager->begin($provider, $actor, 'browser');
                parse_str(parse_url($url, PHP_URL_QUERY), $args);
                $this->assertSame($pkce, isset($args['code_challenge']));

                return $args['state'];
            };

            $cancel = $begin();
            foreach ([null, 'fixture-code'] as $code) {
                try {
                    $manager->resolveIdentity($provider, $actor, 'browser', $cancel, $code);
                    $this->fail('Cancellation accepted');
                } catch (HttpExceptionInterface $error) {
                    $this->assertSame(400, $error->getStatusCode());
                }
            }
            $this->assertSame(0, $provider->exchanges);
            $first = $begin();
            $second = $begin();
            if ($pkce) {
                try {
                    $manager->resolveIdentity($provider, $actor, 'browser', $first, 'fixture-code');
                    $this->fail('Mismatched PKCE accepted');
                } catch (HttpExceptionInterface $error) {
                    $this->assertSame(400, $error->getStatusCode());
                }
            }
            $this->assertSame('fixture-subject', $manager->resolveIdentity($provider, $actor, 'browser', $second, 'fixture-code'));
        }
        Http::assertNothingSent();
    }
}
