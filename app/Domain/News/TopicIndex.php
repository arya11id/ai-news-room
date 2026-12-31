<?php

namespace App\Domain\News;

final class TopicIndex
{
    private array $anchors = [];
    private array $postings = [];

    public function add(int $id, string $title, int $time): int
    {
        $tokens = TopicMatcher::tokens($title);
        $hits = [];
        foreach ($tokens as $token) {
            foreach ($this->postings[$token] ?? [] as $key) {
                $hits[$key] = ($hits[$key] ?? 0) + 1;
            }
        }
        $best = 0;
        $match = $id;
        foreach ($hits as $key => $count) {
            [$words, $anchorTime] = $this->anchors[$key];
            if ($count < 3 || abs($time - $anchorTime) > 172800) {
                continue;
            }
            $value = TopicMatcher::similarity($tokens, $words);
            if ($value > $best || ($value > 0 && $value === $best && $key < $match)) {
                $best = $value;
                $match = $key;
            }
        }
        if ($match === $id) {
            $this->seed($id, $tokens, $time);
        }
        return $match;
    }

    public function seed(int $id, array $tokens, int $time): void
    {
        $this->anchors[$id] = [$tokens, $time];
        foreach ($tokens as $token) {
            $this->postings[$token][] = $id;
        }
    }
}
