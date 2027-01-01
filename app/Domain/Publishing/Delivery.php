<?php

namespace App\Domain\Publishing;

final class Delivery
{
    private static function outbox(): string
    {
        return base_path('../info-vps/ig-outbox');
    }

    public static function ready(): bool
    {
        return is_dir(self::outbox()) && is_writable(self::outbox()) && !is_link(self::outbox())
            && is_file(base_path('../info-vps/delivery/image.php'));
    }

    public static function expose(#[\SensitiveParameter] string $jpeg): string
    {
        if (!self::ready()) throw new \RuntimeException('delivery_unavailable');
        $file=(time()+900).'-'.bin2hex(random_bytes(32)).'.jpg';
        $dir=self::outbox();
        $tmp=tempnam($dir,'pending-');
        if (!$tmp || file_put_contents($tmp,$jpeg)!==strlen($jpeg) || !rename($tmp,"$dir/$file")) {
            if ($tmp) @unlink($tmp);
            throw new \RuntimeException('delivery_failed');
        }
        return 'https://newsroom.guardianofnight.my.id/ig-delivery/'.$file;
    }

    public static function cleanup(): void
    {
        foreach (glob(self::outbox().'/*')?:[] as $path) {
            $name=basename($path);
            if ((preg_match('/^(\d{10})-[a-f0-9]{64}\.jpg$/D',$name,$m) && (int)$m[1]<=time())
                || (str_starts_with($name,'pending-') && filemtime($path)<time()-900)) @unlink($path);
        }
    }
}
