<?php

namespace App\Http\Controllers;

use App\Domain\Pipeline\AgentMonitor;
use App\Domain\News\WorkMode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

final class AgentController
{
    public function index(AgentMonitor $monitor)
    {
        return Inertia::render('Agents',['agents'=>$monitor->agents(),'updated'=>time(),'automation'=>WorkMode::panel()]);
    }

    public function mode(Request $request)
    {
        abort_unless(config('social.auto_publish')===false && app()->environment('local','testing'),403);
        $data=$request->validate([
            'version'=>'required|integer|min:0','enabled'=>'required|boolean','mode'=>'required|in:semi,auto,manual',
            'minimum'=>'required|integer|between:0,100','priority'=>'required|integer|between:0,100',
            'interval'=>'required|integer|between:15,1440','limit'=>'required|integer|between:1,48',
            'start'=>'required|integer|between:0,23','end'=>'required|integer|between:0,23',
            'poll'=>'required|integer|in:5,10,15,20,30,60,90,120,180,240,360,480,720,1440',
        ],['required'=>'Wajib diisi.','integer'=>'Gunakan bilangan bulat.','between'=>'Nilai harus antara :min dan :max.',
            'in'=>'Pilih nilai yang tersedia.']);
        $data['enabled']=$request->boolean('enabled');
        WorkMode::save($data,$request->user()->id);
        return response()->json(WorkMode::panel());
    }

    public function classify()
    {
        abort_if(AgentMonitor::paused('radar-kategori') || config('social.auto_publish')!==false,409);
        \App\Jobs\ClassifyHeadlines::dispatch()->onConnection('redis')->onQueue('default');
        return response()->noContent();
    }

    public function update(Request $request, string $code)
    {
        abort_unless(isset(AgentMonitor::TASKS[$code]) && !in_array($code,['publishing','performance-learning'],true),404);
        abort_unless(config('social.auto_publish')===false,403);
        $request->validate(['paused'=>'required|boolean']);
        $file = AgentMonitor::path().'/pause-'.$code;
        if ($request->boolean('paused')) {
            File::replace($file, (string)time(),0600);
        } elseif (is_file($file)) {
            File::delete($file);
        }
        clearstatcache(true,$file);
        abort_if(AgentMonitor::paused($code)!==$request->boolean('paused'),503);
        return redirect('/agents');
    }
}
