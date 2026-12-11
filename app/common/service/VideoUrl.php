<?php
declare(strict_types=1);

namespace app\common\service;

/**
 * 视频地址签名。
 *
 * 前台永远不直接输出 m3u8 的裸地址，而是给一个带过期时间的签名 URL。
 * 这样用户把地址复制出去，10 分钟后也就失效了。
 * 如果你的 m3u8 在 OSS/COS 上，直接换成官方 SDK 的签名方法即可，逻辑一样。
 */
class VideoUrl
{
    public static function cdn(string $path): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        return rtrim((string) config('site.cdn'), '/') . '/' . ltrim($path, '/');
    }

    public static function sign(string $path, int $ttl = 600, int $uid = 0): string
    {
        $expire = time() + $ttl;
        $secret = (string) config('site.secret');
        $sign   = substr(hash_hmac('sha256', $path . '|' . $expire . '|' . $uid, $secret), 0, 32);

        $sep  = str_contains($path, '?') ? '&' : '?';
        return self::cdn($path) . $sep . 'e=' . $expire . '&u=' . $uid . '&s=' . $sign;
    }

    public static function verify(string $path, int $expire, int $uid, string $sign): bool
    {
        if ($expire < time()) {
            return false;
        }
        $secret  = (string) config('site.secret');
        $expect  = substr(hash_hmac('sha256', $path . '|' . $expire . '|' . $uid, $secret), 0, 32);
        return hash_equals($expect, $sign);
    }
}
