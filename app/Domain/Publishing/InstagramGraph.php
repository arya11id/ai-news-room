<?php

namespace App\Domain\Publishing;

use App\Domain\Social\PublishingQuota;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\Http;

class InstagramGraph
{
    protected function request(SocialAccount $account,string $method,string $path,#[\SensitiveParameter] array $fields): array
    {
        try {
            $version=config('social.instagram.version');
            if (!preg_match('/^v[1-9]\d*\.0$/D',$version)) throw new \RuntimeException();
            $key=SocialAccount::whereKey($account->id)->where('grant_id',$account->grant_id)
                ->where('connection_status','connected_ready')->where('platform','instagram')
                ->where('platform_account_id',$account->platform_account_id)->firstOrFail(['access_token_encrypted'])->access_token_encrypted;
            if (!is_string($key) || trim($key)==='') throw new \RuntimeException();
            $http=Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(8)->withToken($key);
            $response=$http->{$method}("https://graph.facebook.com/$version/$path",$fields);
            $data=json_decode($response->body(),true,flags:JSON_BIGINT_AS_STRING);
            if ($response->successful() && is_array($data) && !isset($data['error'])) return $data;
        } catch (\Throwable) {
            // Never propagate HTTP request objects, response bodies or credentials.
        }
        throw new \RuntimeException('instagram_request_failed');
    }

    private function id(array $data): string
    {
        $id=(string)($data['id']??'');
        if (!preg_match('/^[1-9]\d{0,39}$/D',$id)) throw new \RuntimeException('missing_id');
        return $id;
    }

    public function preflight(SocialAccount $account): void
    {
        $id=$account->platform_account_id;
        $me=$this->request($account,'get',$id,['fields'=>'id,username']);
        if ($this->id($me)!==(string)$id || ($me['username']??null)!==$account->username) throw new \RuntimeException('account_changed');
        if (PublishingQuota::check(fn()=>$this->request($account,'get',"$id/content_publishing_limit",['fields'=>'quota_usage,config']))!=='allowed') {
            throw new \RuntimeException('quota_unavailable');
        }
    }

    protected function mediaUrl(#[\SensitiveParameter] string $bytes): string
    {
        return Delivery::expose($bytes);
    }

    public function child(SocialAccount $account,#[\SensitiveParameter] string $bytes): string
    {
        return $this->id($this->request($account,'post',$account->platform_account_id.'/media',[
            'image_url'=>$this->mediaUrl($bytes),'is_carousel_item'=>'true',
        ]));
    }

    public function carousel(SocialAccount $account,array $ids,string $caption): string
    {
        if (count(array_unique($ids))!==5) throw new \RuntimeException('children_invalid');
        return $this->id($this->request($account,'post',$account->platform_account_id.'/media',[
            'media_type'=>'CAROUSEL','children'=>implode(',',$ids),'caption'=>$caption,
        ]));
    }

    public function status(SocialAccount $account,string $container): string
    {
        if (!ctype_digit($container)) throw new \RuntimeException('invalid_container');
        return $this->request($account,'get',$container,['fields'=>'status_code'])['status_code']??'UNKNOWN';
    }

    public function publish(SocialAccount $account,string $container): string
    {
        return $this->id($this->request($account,'post',$account->platform_account_id.'/media_publish',['creation_id'=>$container]));
    }
}
