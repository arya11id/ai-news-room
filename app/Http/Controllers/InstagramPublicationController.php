<?php

namespace App\Http\Controllers;

use App\Domain\Publishing\{Delivery,InstagramEdition,InstagramPublisher};
use Illuminate\Http\Request;
use Inertia\Inertia;

final class InstagramPublicationController
{
    public function show(Request $request,InstagramEdition $edition)
    {
        $snapshot=$edition->snapshot();
        $target=InstagramPublisher::targets()->first(['status','social_account_id']);
        $accounts=[];
        if (!$target && Delivery::ready()) {
            foreach ($edition->accounts() as $a) {
                [$digest]=$edition->bind($snapshot,$a['id']);
                $accounts[]=['id'=>$a['id'],'name'=>$a['username'],'digest'=>$digest];
            }
        }
        return Inertia::render('InstagramPublication',[
            'accounts'=>$accounts,'state'=>$target?->status,'caption'=>$snapshot['caption'],
            'slides'=>array_map(fn($i)=>'/publikasi/instagram/865/slide/'.$i.'/'.$snapshot['digest'],array_keys($snapshot['images'])),
        ])->toResponse($request)->header('Cache-Control','private, no-store');
    }

    public function slide(int $index,string $digest,InstagramEdition $edition)
    {
        $snapshot=$edition->snapshot();
        abort_unless(hash_equals($snapshot['digest'],$digest) && isset($snapshot['images'][$index]),404);
        return response($snapshot['images'][$index],200,[
            'Content-Type'=>'image/jpeg','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store',
            'Cross-Origin-Resource-Policy'=>'same-origin',
        ]);
    }

    public function confirm(Request $request,InstagramPublisher $publisher)
    {
        $data=$request->validate([
            'account'=>['required','integer','min:1'],'digest'=>['required','string','regex:/^[a-f0-9]{64}$/D'],
            'reviewed'=>['accepted'],'confirmation'=>['required','string','in:TERBITKAN 865'],
        ]);
        $publisher->confirm($request->user(),(int)$data['account'],$data['digest']);
        return response()->json(['state'=>'queued'],202)->header('Cache-Control','no-store');
    }
}
