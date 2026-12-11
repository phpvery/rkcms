<?php
// 全局中间件（ThinkPHP 8 从项目根目录的 middleware.php 加载）
return [
    \think\middleware\SessionInit::class,
    \think\app\MultiApp::class,
];
