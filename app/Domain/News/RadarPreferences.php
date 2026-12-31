<?php

namespace App\Domain\News;

use Illuminate\Support\Facades\{DB,File,Storage};
use Illuminate\Validation\ValidationException;

final class RadarPreferences
{
    public static function clean(): array
    {
        return array_values(array_diff(array_keys(RadarCategories::LABELS),['politik','pending']));
    }

    public static function normalize(array $values): array
    {
        return array_values(array_intersect(array_keys(RadarCategories::LABELS),$values));
    }

    public const BASE = ['source'=>null,'age'=>null,'minimum'=>0,'sort'=>'priority'];

    public function defaults(int $user): array
    {
        return $this->load($user)['categories'];
    }

    public function load(int $user): array
    {
        $disk = Storage::disk('local');
        $path = "preferences/radar/$user.json";
        $data = $disk->exists($path) ? json_decode($disk->get($path),true) : [];
        if (!is_array($data)) $data=[];
        // Version one contained only a flat list of category codes.
        if (array_is_list($data)) $data=['categories'=>$data];
        $values=$data['categories']??[];
        $categories=is_array($values) ? self::normalize(array_filter($values,'is_string')) : [];
        $source=$data['source']??null;
        return [
            'categories'=>$categories ?: self::clean(),
            'source'=>is_int($source) && DB::table('news_sources')->where('id',$source)->exists() ? $source : null,
            'age'=>in_array($data['age']??null,['24','72','168','unknown'],true) ? $data['age'] : null,
            'minimum'=>is_int($data['minimum']??null) ? max(0,min(100,$data['minimum'])) : 0,
            'sort'=>in_array($data['sort']??null,['priority','latest','coverage'],true) ? $data['sort'] : 'priority',
        ];
    }

    public function save(int $user,array $values,array $settings=[]): void
    {
        $values=self::normalize($values);
        if (!$values) throw ValidationException::withMessages(['categories'=>'Pilih minimal satu kategori.']);
        $settings+=$this->load($user);
        $preferences=[
            'categories'=>$values,
            'source'=>isset($settings['source']) ? (int)$settings['source'] : null,
            'age'=>isset($settings['age']) ? (string)$settings['age'] : null,
            'minimum'=>(int)$settings['minimum'],
            'sort'=>$settings['sort'],
        ];
        $disk=Storage::disk('local');
        File::ensureDirectoryExists($disk->path('preferences/radar'),0700,true);
        File::replace($disk->path("preferences/radar/$user.json"),json_encode($preferences,JSON_THROW_ON_ERROR),0600);
        if ($this->load($user)!==$preferences) {
            throw ValidationException::withMessages(['categories'=>'Pilihan belum tersimpan. Silakan coba lagi.']);
        }
    }
}
