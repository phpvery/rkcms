<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------

// [ 应用入口文件 ]
namespace think;

/*
 * 不在tp加载后判断，为了安全的使用exit()
 * 使用绝对路径，确保花里胡哨的url均能正确判定和跳转
 */
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Max-Age: 86400");
    header("Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: " . $_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']);
    header("Access-Control-Allow-Origin: *");
    exit();
}

$rootPath = $_SERVER['DOCUMENT_ROOT'] . DIRECTORY_SEPARATOR;
$server   = isset($_REQUEST['server']) || isset($_SERVER['HTTP_SERVER']) || substr($_SERVER['REQUEST_URI'], 1, 9) == 'index.php';
if (!$server) {
    // 用户访问前端
    if (!is_file($rootPath . 'install.lock') && is_file($rootPath . 'install' . DIRECTORY_SEPARATOR . 'index.html')) {
        header("location:" . DIRECTORY_SEPARATOR . 'install' . DIRECTORY_SEPARATOR);
        exit();
    }
    if (is_file($rootPath . 'index.html')) {
        header("location:" . DIRECTORY_SEPARATOR . 'index.html');
        exit();
    }
}

require __DIR__ . '/../vendor/autoload.php';
require dirname(__DIR__, 2) . '/redis_boot.php';

/*
 * SPA 刷新兜底：浏览器直接访问 /admin/xxx/yyy 这类前端路由时回到 /admin/；
 * 后台 API 一律带「控制器.方法」（含点）或第一段就是已有控制器类，不会命中。
 */
$reqPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'GET'
    && str_starts_with($reqPath, '/admin/')
    && !str_ends_with($reqPath, '/')
    && !str_contains($reqPath, '.')
    && !is_file(__DIR__ . substr($reqPath, strlen('/admin')))
) {
    $seg1 = explode('/', trim($reqPath, '/'))[1] ?? '';
    $api  = $seg1 !== '' && class_exists('app\\admin\\controller\\' . ucfirst($seg1));
    if (!$api) {
        // 前端路由刷新统一回到入口，避免子路径下资与路由解析异常
        header('Location: /admin/');
        exit();
    }
}

// 先初始化应用，读后台「系统配置 → 缓存与 Redis」决定缓存驱动
$app = new App();
$app->initialize();
apply_redis_switch($app);

// 执行HTTP应用并响应
$http = $app->http;

$response = $http->run();

$response->send();

$http->end($response);
