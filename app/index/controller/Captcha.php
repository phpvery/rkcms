<?php
declare(strict_types=1);

namespace app\index\controller;

use think\exception\HttpException;
use think\Response;

/**
 * 图形验证码（SVG，不依赖 GD 扩展）。
 * 验证码内容存 session，由 common.php 的 captcha_new()/captcha_check() 维护。
 */
class Captcha
{
    public function image()
    {
        if (!captcha_enabled()) {
            throw new HttpException(404);
        }
        $code = captcha_new();

        $w = 116;
        $h = 40;
        $colors = ['#f27c9d', '#ffd166', '#7ee0c0', '#8fb8ff', '#ff9d7a'];

        $svg  = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
        $svg .= '<rect width="100%" height="100%" fill="#1b1d24"/>';
        for ($i = 0; $i < 2; $i++) {
            $svg .= '<line x1="' . random_int(0, $w) . '" y1="' . random_int(0, $h) . '" x2="' . random_int(0, $w) . '" y2="' . random_int(0, $h) . '" stroke="rgba(255,255,255,.16)" stroke-width="1"/>';
        }
        for ($i = 0; $i < 16; $i++) {
            $svg .= '<circle cx="' . random_int(0, $w) . '" cy="' . random_int(0, $h) . '" r="' . random_int(1, 2) . '" fill="rgba(255,255,255,.14)"/>';
        }
        for ($i = 0; $i < 4; $i++) {
            $x   = 14 + $i * 24;
            $y   = 28 + random_int(-3, 3);
            $rot = random_int(-16, 16);
            $col = $colors[random_int(0, count($colors) - 1)];
            $ch  = $code[$i];
            $svg .= '<text x="' . $x . '" y="' . $y . '" fill="' . $col . '" font-size="22" font-weight="700" font-family="Consolas,Menlo,monospace" transform="rotate(' . $rot . ' ' . $x . ' ' . $y . ')">' . $ch . '</text>';
        }
        $svg .= '</svg>';

        return Response::create($svg, 'html', 200)->header([
            'Content-Type'  => 'image/svg+xml',
            'Cache-Control' => 'no-store, no-cache',
            'Pragma'        => 'no-cache',
        ]);
    }
}