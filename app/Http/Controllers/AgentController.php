<?php

namespace App\Http\Controllers;

use App\Domain\Pipeline\AgentMonitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

final class AgentController
{
    public function index(AgentMonitor $monitor)
    {
        return Inertia::render('Agents',['agents'=>$monitor->agents(),'updated'=>time()]);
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
