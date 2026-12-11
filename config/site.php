<?php
// 站点基础配置。生产环境请用 .env 覆盖，不要提交密钥。
return [
    // 站点名，用于模板 title
    'name'      => env('site.name', '短剧站'),
    // 前台根地址，末尾不带 /（生成链接用；留空则用当前域名）
    'base_url'  => env('site.base_url', ''),
    // 视频/图片 CDN 前缀，例如 https://img.example.com
    'cdn'       => env('site.cdn', ''),
    // 视频地址签名密钥，务必改成随机串
    'secret'    => env('site.secret', 'please-change-this-secret'),
    // 列表每页条数
    'page_size' => 24,
    // 默认免费试看集数
    'free_ep'   => 3,
];
