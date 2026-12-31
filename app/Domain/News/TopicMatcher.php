<?php

namespace App\Domain\News;

final class TopicMatcher
{
    private const STOP = 'ada agar akan aku anda antara apa atau bagi bahwa baru bagaimana bisa buat dalam dan dari dengan dia di jadi juga karena ke kembali kini lagi lalu lewat masih mereka mulai oleh pada para saat saja sampai sejak setelah sudah tahun tak tapi telah tentang terkait terus tidak untuk usai yang ini itu hari kata jadi soal ungkap sebut resmi kabar berita video foto update terkini the and for from with after says this that over into about';

    public static function words(string $value): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($value), $parts);
        return array_values(array_unique(array_filter($parts[0], fn ($w) => mb_strlen($w) > 1)));
    }

    public static function tokens(string $title): array
    {
        return array_slice(array_values(array_diff(self::words($title), explode(' ', self::STOP))), 0, 32);
    }

    public static function similarity(array $a, array $b): float
    {
        $same = array_intersect($a, $b);
        $count = count($same);
        if ($count < 3 || count(array_filter($same, fn ($w) => ! is_numeric($w))) < 2) {
            return 0;
        }
        $dice = 2 * $count / (count($a) + count($b));
        return $dice >= ($count === 3 ? 0.65 : 0.52) ? $dice : 0;
    }
}
