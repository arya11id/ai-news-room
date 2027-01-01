<?php

namespace App\Domain\Pipeline;

use App\Domain\News\FeedFetcher;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class RssPhoto
{
    public static function options(int $candidate): array
    {
        $json = DB::table('news_candidates')->where('id',$candidate)->value('image_candidates');
        $urls = [];
        foreach (json_decode($json ?? '[]',true) ?: [] as $item) {
            $url = is_array($item) ? ($item['url'] ?? null) : $item;
            if (is_string($url) && $url !== '') $urls[] = $url;
        }
        return array_slice(array_values(array_unique($urls)),0,5);
    }

    private static function path(int $candidate,string $url): string
    {
        return 'g4/rss/'.$candidate.'/'.hash('sha256',$url).'.jpg';
    }

    public static function sanitize(string $bytes): string
    {
        $size = @getimagesizefromstring($bytes);
        if (!$size || !in_array($size[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true) ||
            min($size[0],$size[1])<48 || max($size[0],$size[1])>4096 || $size[0]*$size[1]>10000000) {
            throw new RuntimeException('invalid_image');
        }
        $jpeg = Contract::local('cover',['upload'=>base64_encode($bytes),'width'=>$size[0],'height'=>$size[1]]);
        if (!str_starts_with($jpeg,"\xff\xd8\xff") || strlen($jpeg)>2097152) throw new RuntimeException('invalid_image');
        return $jpeg;
    }

    public static function preview(int $candidate,int $index): string
    {
        $url = self::options($candidate)[$index] ?? null;
        abort_unless($url,404);
        $path = self::path($candidate,$url);
        $disk = Storage::disk('local');
        if ($disk->exists($path)) return $disk->get($path);
        $jpeg = self::sanitize(app(FeedFetcher::class)->image($url));
        $temp = $path.'.'.bin2hex(random_bytes(8));
        try {
            if (!$disk->put($temp,$jpeg,'private') || !$disk->move($temp,$path)) throw new RuntimeException('photo_failed');
        } finally {
            if ($disk->exists($temp)) $disk->delete($temp);
        }
        return $jpeg;
    }

    public static function selected(int $candidate,int $index,string $hash): array
    {
        $url = self::options($candidate)[$index] ?? null;
        $bytes = $url ? Storage::disk('local')->get(self::path($candidate,$url)) : null;
        if (!$bytes || !hash_equals(hash('sha256',$bytes),$hash)) {
            throw ValidationException::withMessages(['rss'=>'Foto RSS berubah. Muat ulang dan pilih kembali.']);
        }
        return [$bytes,['candidate'=>$candidate,'index'=>$index,'source_hash'=>hash('sha256',$url)]];
    }
}
