<?php
// 用 PHP 内置服务器本地预览：php -S 127.0.0.1:8000 -t public public/router.php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($path !== '/' && is_file(__DIR__ . $path)) {
    return false; // 交给内置服务器直接吐静态文件
}

require __DIR__ . '/index.php';
