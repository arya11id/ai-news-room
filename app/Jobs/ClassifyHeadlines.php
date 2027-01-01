<?php

namespace App\Jobs;

use App\Domain\News\RadarCategories;
use Illuminate\Contracts\Queue\{ShouldBeUnique,ShouldQueue};
use Illuminate\Foundation\Queue\Queueable;

final class ClassifyHeadlines implements ShouldQueue,ShouldBeUnique
{
    use Queueable;
    public int $tries=1;
    public int $uniqueFor=180;

    public function handle(RadarCategories $categories): void
    {
        $categories->batch();
    }
}
