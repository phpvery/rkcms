<?php
// 远程 FTP 图床配置（缩略图/封面走这里）
// 访问域名由 ftp.url 决定：上传只是把文件放到 FTP 服务器，
// 浏览器读图走的是那台服务器上的 Web 服务（或它前面的 CDN）。
return [
    'host'    => env('ftp.host', ''),
    'port'    => (int) env('ftp.port', 21),
    'user'    => env('ftp.user', ''),
    'pass'    => env('ftp.pass', ''),
    // 远程根目录（相对 FTP 登录后的家目录），末尾不带 /
    'root'    => env('ftp.root', '/html/duanju'),
    // 图片访问前缀，末尾不带 /
    'url'     => env('ftp.url', ''),
    // 被动模式，公网 FTP 基本都要开
    'passive' => (bool) env('ftp.passive', true),
    'timeout' => (int) env('ftp.timeout', 10),
    // 上传失败时是否降级存本地（public/uploads），保证发布不中断
    'fallback_local' => (bool) env('ftp.fallback_local', true),
];
