<?php
/**
 * RKCMS 前台入口
 */
namespace think;

require __DIR__ . '/../vendor/autoload.php';

// think-template v3 在 PHP 8.4+ 仍有隐式可空参数告警，生产环境不把它升级成异常
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

require __DIR__ . '/../redis_boot.php';

// 先初始化应用，读取后台「系统配置 → 缓存与 Redis」决定缓存驱动
$app = new App();
$app->initialize();

apply_redis_switch($app);

// 执行 HTTP 应用并响应
$http = $app->http;
$response = $http->run();
$response->send();

// 必须调用，否则 session 不落盘（SessionInit 的 end() 不会执行，登录状态永远丢失）
$http->end($response);
