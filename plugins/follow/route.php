<?php

use think\facade\Route;

// 追更插件路由
Route::post('follow/toggle', '\plugins\follow\Controller@toggle');
