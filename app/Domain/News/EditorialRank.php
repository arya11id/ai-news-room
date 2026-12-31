<?php

namespace App\Domain\News;

final class EditorialRank
{
    public static function score(?int $hours, int $sources, int $articles, int $matched, int $terms): array
    {
        // When no focus is supplied, redistribute its points across observed signals.
        $scale = $terms ? 1 : 2;
        $fresh = match (true) {
            $hours === null || $hours < 0 => 0,
            $hours < 3 => 25,
            $hours < 6 => 22,
            $hours < 12 => 18,
            $hours < 24 => 14,
            $hours < 48 => 8,
            $hours < 72 => 4,
            default => 0,
        };
        $parts = [
            'focus' => $terms ? (int) round(50 * $matched / $terms) : null,
            'freshness' => $scale * $fresh,
            'coverage' => $scale * min(15, 5 * $sources),
            'followup' => $scale * min(10, 5 * ($articles - 1)),
        ];

        return ['score' => array_sum($parts), 'parts' => $parts];
    }
}
