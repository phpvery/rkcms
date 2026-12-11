<?php

use think\facade\Route;

// 会员收藏插件路由
Route::post('fav/toggle', '\plugins\favorite\Controller@toggle');
