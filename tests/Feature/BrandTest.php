<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandTest extends TestCase
{
    private function data(): array
    {
        return ['name' => 'Kabar '.bin2hex(random_bytes(5)), 'handle' => '@kabar',
            'primary' => '#162030', 'accent' => '#FFDA42', 'voice' => 'Ringkas dan lugas',
            'audience' => 'Pembaca lokal', 'font' => 'Anton', 'template' => 'headline',
            'accounts' => [], 'active' => true];
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
    }

    public function test_kit_variants_rules_and_platform_calls_are_private_and_isolated(): void
    {
        Storage::fake('local');
        $admin = $this->member();
        $this->actingAs($admin);
        $data = $this->data();
        $kit = ['palette' => ['#ff6600', '#123456'], 'rules' => 'Sertakan sumber.',
            'blocked' => " viral \nVIRAL\npasti   untung\nC++",
            'cta' => ['instagram' => 'Ikuti kami', 'threads' => 'Balas utas', 'facebook_page' => 'Baca berita', 'tiktok' => 'Lihat video']];
        $this->post('/brands', $data + ['kit' => $kit, 'logo' => $this->png(), 'onLight' => $this->png(), 'onDark' => $this->png()])
            ->assertRedirect('/brands');
        $id = DB::table('brand_profiles')->where('name', $data['name'])->sole()->id;
        $url = '/brands/'.$id;
        $this->assertCount(3, Storage::disk('local')->allFiles('brand-logos'));
        $this->get($url.'/logo?variant=onDark')->assertOk();
        $this->get($url.'/logo?variant=other')->assertNotFound();
        $this->actingAs($this->member('Viewer'))->get($url.'/logo?variant=onLight')->assertForbidden();
        $this->actingAs($admin);
        $this->post($url, $data + ['version' => 1, 'removeLight' => true])->assertRedirect('/brands');
        $this->get($url.'/logo?variant=onLight')->assertNotFound();
        $this->get($url.'/logo?variant=onDark')->assertOk();
        $this->get($url.'/logo')->assertOk();
        $page = $this->get('/brands')->assertDontSee('brand-logos/')->viewData('page');
        $saved = collect(data_get($page, 'props.brands'))->firstWhere('id', $id);
        $this->assertSame("viral\npasti untung\nC++", $saved['kit']['blocked']);
        $this->assertSame(['#FF6600', '#123456'], $saved['kit']['palette']);
        $this->assertEquals($kit['cta'], $saved['kit']['cta']);
        $this->assertSame($kit['rules'], $saved['kit']['rules']);
        $this->assertNull($saved['lightUrl']);
        $this->assertNotEmpty($saved['darkUrl']);
        $this->post($url, $data + ['version' => 2, 'onDark' => $this->png()])->assertRedirect('/brands');
        $this->post($url, $data + ['version' => 3, 'onDark' => UploadedFile::fake()->create('x.svg', 1, 'image/svg+xml')])
            ->assertSessionHasErrors('onDark');
        foreach (['VIRAL!', 'Pasti   Untung.', 'C++!'] as $text) {
            $kit['cta']['threads'] = $text;
            $this->postJson($url, $data + ['version' => 3, 'kit' => $kit])->assertUnprocessable()->assertJsonValidationErrors('kit.cta.threads');
        }
        $kit['cta']['threads'] = 'Antiviral';
        foreach ([['red'], ['#ff6600', '#FF6600'], array_fill(0, 7, '#AAAAAA')] as $bad) {
            $this->postJson($url, $data + ['version' => 3, 'kit' => ['palette' => $bad] + $kit])->assertUnprocessable();
        }
        $this->post($url, $data + ['version' => 3, 'kit' => $kit])->assertRedirect('/brands');
        $this->assertSame(4, (int) DB::table('brand_profiles')->where('id', $id)->value('settings->version'));
        $this->post('/brands', $this->data())->assertRedirect('/brands');
        $other = collect(data_get($this->get('/brands')->viewData('page'), 'props.brands'))->firstWhere('id', DB::table('brand_profiles')->max('id'));
        $this->assertSame([], $other['kit']['palette']);
        $this->assertEmpty($other['kit']['cta']['threads']);
    }

    public function test_brand_history_repairs_files_and_prevents_stale_or_cross_brand_restore(): void
    {
        Storage::fake('local');
        $admin = $this->member();
        $this->actingAs($admin);
        $data = $this->data();
        $this->post('/brands', $data + ['logo' => $this->png(), 'onLight' => $this->png(), 'onDark' => $this->png()])->assertRedirect('/brands');
        $id = DB::table('brand_profiles')->where('name', $data['name'])->sole()->id;
        $url = '/brands/'.$id;
        $this->getJson($url.'/integrity')->assertJsonPath('logo','ok')->assertJsonPath('onLight','ok')->assertJsonPath('onDark','ok');
        $this->post($url, ['version' => 1, 'voice' => 'Baru', 'removeLight' => true, 'active' => false] + $data)->assertRedirect('/brands');
        $disk = Storage::disk('local');
        $path = DB::table('brand_profiles')->where('id',$id)->value('settings->logo');
        $disk->put($path, 'corrupt');
        $this->getJson($url.'/integrity')->assertJsonPath('logo','damaged')->assertJsonPath('onLight','empty');
        $this->get($url.'/logo')->assertNotFound();
        $this->postJson($url.'/restore/1', ['version' => 1])->assertUnprocessable();
        $this->postJson($url.'/restore/999', ['version' => 2])->assertNotFound();
        $this->post($url.'/restore/1', ['version' => 2])->assertRedirect('/brands');
        $this->getJson($url.'/integrity')->assertJsonPath('logo','ok')->assertJsonPath('onLight','ok')->assertJsonPath('onDark','ok');
        $row = DB::table('brand_profiles')->find($id);
        $this->assertFalse($row->is_active);
        $settings = json_decode($row->settings,true);
        $this->assertSame(3,$settings['version']);
        $this->assertSame($data['voice'],$settings['voice']);
        $this->assertDatabaseHas('audit_logs',['subject_id'=>$id,'action'=>'brand.restored']);
        $copy = $this->data();
        $this->post('/brands',$copy)->assertRedirect();
        $other = DB::table('brand_profiles')->where('name',$copy['name'])->sole()->id;
        $this->postJson('/brands/'.$other.'/restore/2', ['version'=>1])->assertNotFound();
        $disk->put($disk->allFiles('brand-history')[0], 'corrupt');
        $this->postJson($url.'/restore/1',['version'=>3])->assertUnprocessable();
        $this->assertSame(3,(int) DB::table('brand_profiles')->where('id',$id)->value('settings->version'));
        $file = $disk->allFiles('brand-history')[0];
        $disk->delete($file);
        $disk->makeDirectory('backups');
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($disk->path('backups/newsroom-20261223-120000-0123456789abcdef0123.zip'), \ZipArchive::CREATE));
        $password = bin2hex(hash_hkdf('sha256', app('encrypter')->getKey(), 32, 'newsroom-local-backup-v1'));
        $image = $this->png()->get();
        foreach (['brands/manifest.json' => json_encode([$file => hash('sha256',$image)]), 'brands/0' => $image] as $entry => $body) {
            $this->assertTrue($zip->addFromString($entry, $body));
            $this->assertTrue($zip->setEncryptionName($entry, \ZipArchive::EM_AES_256, $password));
        }
        $this->assertTrue($zip->close());
        $this->post($url.'/restore/1',['version'=>3])->assertRedirect('/brands');
        $this->assertSame(hash('sha256',$image), hash('sha256',$disk->get($file)));
        $this->getJson($url.'/integrity')->assertJsonPath('onDark','ok')->assertJsonPath('onLight','ok')->assertJsonPath('logo','ok');
        $this->actingAs($this->member('Viewer'))->getJson($url.'/integrity')->assertForbidden();
        $this->postJson($url.'/restore/1',['version'=>3])->assertForbidden();
    }

    public function test_transfer_is_configuration_only_and_creates_an_inactive_copy(): void
    {
        $this->actingAs($this->member());
        $data = $this->data();
        $this->post('/brands',$data)->assertRedirect();
        $id = DB::table('brand_profiles')->where('name',$data['name'])->sole()->id;
        $url = '/brands/'.$id.'/export';
        $export = $this->get($url)->assertOk()->assertDownload()->assertDontSee('accounts')->assertDontSee('logo')->json();
        $this->assertSame($data['name'],$export['profile']['name']);
        $file = fn ($payload) => UploadedFile::fake()->createWithContent('config.json',json_encode($payload));
        $name = $data['name'].' Salinan';
        $this->post('/brands/import',['copyName'=>$name,'config'=>$file($export)])->assertRedirect('/brands');
        $copy = DB::table('brand_profiles')->where('name',$name)->sole();
        $this->assertFalse($copy->is_active);
        $this->assertSame([], json_decode($copy->settings,true)['accounts']);
        $export['profile']['accounts'] = [1];
        $this->postJson('/brands/import',['copyName'=>'Bad','config'=>$file($export)])->assertUnprocessable();
        $this->actingAs($this->member('Viewer'))->get($url)->assertForbidden();
        $this->post('/brands/import')->assertForbidden();
    }

    public function test_brand_logo_authorization_edits_and_archive(): void
    {
        Storage::fake('local');
        $data = $this->data();
        $viewer = $this->member('Viewer');
        $this->actingAs($viewer)->get('/brands')->assertForbidden();
        $this->postJson('/brands', $data)->assertForbidden();
        $admin = $this->member();
        $this->actingAs($admin)->postJson('/brands', ['primary' => 'red', 'accounts' => [999999999]] + $data)
            ->assertUnprocessable()->assertJsonValidationErrors('primary');
        $this->postJson('/brands', ['accounts' => [999999999]] + $data)->assertUnprocessable();
        $this->post('/brands', ['logo' => UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml')] + $data)
            ->assertSessionHasErrors('logo');
        $logo = UploadedFile::fake()->createWithContent('logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
        $this->post('/brands', ['logo' => $logo] + $data)->assertRedirect('/brands');
        $id = DB::table('brand_profiles')->where('name', $data['name'])->sole()->id;
        $url = '/brands/'.$id;
        $this->get('/brands')->assertOk()->assertSee($data['name'])->assertDontSee('brand-logos/');
        $this->get($url.'/logo')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($viewer)->get($url.'/logo')->assertForbidden();
        $this->postJson($url, $data)->assertForbidden();
        $this->actingAs($admin)->postJson('/brands', ['name' => strtolower($data['name'])] + $data)
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->post($url, ['version' => 1, 'active' => false, 'removeLogo' => true] + $data)->assertRedirect('/brands');
        $this->get($url.'/logo')->assertNotFound();
        $this->assertDatabaseHas('brand_profiles', ['id' => $id, 'is_active' => false]);
        $this->postJson($url, ['version' => 1] + $data)->assertUnprocessable()->assertJsonValidationErrors('version');
        $this->post($url, ['version' => 2] + $data)->assertRedirect('/brands');
        $this->assertDatabaseHas('audit_logs', ['action' => 'brand.updated', 'subject_id' => $id]);
        $this->assertDatabaseHas('brand_profiles', ['id' => $id, 'is_active' => true]);
    }
}
