<?php

/**
 * 前台（index 应用）路由
 *
 * ThinkPHP 8 多应用模式下，路由文件放在「应用目录/route/」里才能生效，
 * 即 app/index/route/route.php（不是根目录 route/app.php）。
 * 规则里的控制器地址是「应用内相对地址」：控制器/方法。
 */

use think\facade\Route;

Route::get('/', 'Index/index');
Route::get('search', 'Index/search');

Route::get('browse', 'Browse/index');
Route::get('browse/:cid', 'Browse/index')->pattern(['cid' => '\d+']);
Route::get('list', 'Browse/index');
Route::get('list/:cid', 'Browse/index')->pattern(['cid' => '\d+']);

Route::get('drama/:id', 'Detail/index')->pattern(['id' => '\d+']);
Route::get('play/:id/:ep', 'Play/index')->pattern(['id' => '\d+', 'ep' => '\d+']);

Route::get('captcha', 'Captcha/image');
Route::get('login', 'Account/login');
Route::post('login', 'Account/doLogin');
Route::post('register', 'Account/register');
Route::get('logout', 'Account/logout');
Route::get('me', 'Account/me');

Route::get('vip', 'Recharge/index');
Route::post('vip/redeem', 'Recharge/redeem');

// 插件路由：plugins/{name}/route.php，启用状态才加载（收藏、追更等插件的 AJAX 接口）
foreach (glob(root_path() . 'plugins' . DIRECTORY_SEPARATOR . '*' . DIRECTORY_SEPARATOR . 'route.php') ?: [] as $__pluginRoute) {
    $__pluginName = basename(dirname($__pluginRoute));
    if (\app\common\library\Plugin::isEnabled($__pluginName)) {
        include $__pluginRoute;
    }
}
