<?php

use App\Domain\News\{RadarPreferences,RadarCategories};
use App\Http\Controllers\RadarController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

if (PHP_SAPI!=='cli' || !app()->environment('testing','local')) exit(1);
$service=app(RadarPreferences::class);
$controller=app(RadarController::class);
$disk=Storage::disk('local');
$first=-random_int(1000000,PHP_INT_MAX-1);
$other=$first-1;
$path="preferences/radar/$first.json";
if ($disk->exists($path)) throw new RuntimeException('collision');
$check=static function(bool $result,string $name) {
    if (!$result) throw new RuntimeException($name);
    echo "OK $name\n";
};
$request=static function(int $id,array $fields=[],bool $post=false) {
    $request=Request::create($post?'/radar/preferences':'/api/radar',$post?'POST':'GET',$fields);
    $user=new class($id) {
        public function __construct(public int $id){}
        public function can(string $ability): bool {return false;}
    };
    $request->setUserResolver(fn()=>$user);
    return $request;
};
$read=static fn(int $id,array $fields=[])=>$controller->index($request($id,$fields))->getData(true);
$save=static fn(array $fields)=>$controller->preferences($request($first,$fields,true),$service);
try {
    $check($read($first)['filters']['categories']===RadarPreferences::clean(),'new account');
    $disk->put($path,json_encode(['teknologi','pendidikan']),'private');
    $legacy=$service->load($first);
    $check($legacy['categories']===['teknologi','pendidikan'] && $legacy['source']===null && $legacy['minimum']===0,'legacy categories');
    $wanted=['ekonomi','olahraga','hukum'];
    $response=$save(['categories'=>$wanted,'view'=>'articles','q'=>'Jakarta','page'=>3]);
    parse_str(parse_url($response->getTargetUrl(),PHP_URL_QUERY)??'',$query);
    $check(($query['q']??'')==='Jakarta' && !isset($query['page']) && !isset($query['categories']),'redirect');
    $check($disk->getVisibility($path)==='private','private storage');
    $check($read($other)['filters']['categories']===RadarPreferences::clean(),'account isolation');
    $check($read($first,['category'=>'politik'])['filters']['categories']===['politik'],'old URL');
    $check($read($first,['categories'=>['politik','publik']])['filters']['categories']===['politik','publik'],'temporary override');
    foreach (['topics','articles'] as $view) {
        $seen=[];
        $page=1;
        do {
            $result=$read($first,['view'=>$view,'page'=>$page]);
            $check($result['filters']['categories']===$wanted && $result['defaultCategories']===$wanted,"$view default $page");
            foreach ($result['articles'] as $article) {
                foreach ([$article,...$article['related']] as $member) {
                    if (!in_array($member['category'],array_intersect_key(RadarCategories::LABELS,array_flip($wanted)),true)) {
                        throw new RuntimeException('foreign category');
                    }
                    $seen[$member['id']]=1;
                }
            }
        } while (++$page<=$result['last']);
        $expected=array_sum(array_intersect_key($result['categoryCounts'],array_flip($wanted)));
        $check(count($seen)===$expected && $result['articleCount']===$expected,"$view union $expected");
    }
    foreach ([[],['invalid'],['publik','publik'],['category'=>'publik'],'ekonomi'] as $bad) {
        try { $save(['categories'=>$bad]); throw new RuntimeException('bad input'); }
        catch (ValidationException) {}
    }
    $check($service->defaults($first)===$wanted,'invalid requests leave defaults unchanged');
    $source=DB::table('news_sources')->orderBy('id')->value('id');
    $check((bool)$source,'source available');
    $input=['categories'=>$wanted,'source'=>(string)$source,'age'=>'72','minimum'=>'20','sort'=>'coverage'];
    $save($input+['q'=>'sample','multiple'=>'1','focus'=>'sample','view'=>'articles']);
    $expected=['categories'=>$wanted,'source'=>$source,'age'=>'72','minimum'=>20,'sort'=>'coverage'];
    $check($service->load($first)===$expected,'five settings persisted without temporary fields');
    $reload=$read($first);
    $check($reload['defaultFilters']===$expected && $reload['filters']==$expected,'reopen with saved defaults');
    $check($service->load($other)===['categories'=>RadarPreferences::clean()]+RadarPreferences::BASE,'other account unchanged');
    $bypass=$read($first,['source'=>'all','age'=>'all','minimum'=>'0','sort'=>'latest']);
    $check($bypass['filters']['source']===null && $bypass['filters']['age']===null && (int)$bypass['filters']['minimum']===0 && $bypass['filters']['sort']==='latest','temporary all and zero');
    $check($read($first)['defaultFilters']===$expected,'default preserved');
    foreach ([['source'=>'999999999'],['age'=>'100'],['sort'=>'unsafe'],['minimum'=>'101'],['minimum'=>'-1']] as $bad) {
        try { $save($bad+$input); throw new RuntimeException('unexpected acceptance'); }
        catch (ValidationException) {}
    }
    $check($service->load($first)===$expected,'invalid fields rejected');
    $save(['categories'=>$wanted,'source'=>'all','age'=>'all','minimum'=>'0','sort'=>'priority']);
    $check($service->load($first)===['categories'=>$wanted]+RadarPreferences::BASE,'clear all');
    $check(RadarCategories::match(['ekonomi','teknologi'],['teknologi'])==='teknologi','secondary preference');
    $check(RadarCategories::match(['ekonomi','politik'],['ekonomi'])==='politik','politics exclusion');
    $save(['categories'=>['teknologi']]);
    $check($read($first)['filters']['categories']===['teknologi'],'overwrite');
} finally {
    $disk->delete($path);
}
