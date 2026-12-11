<?php

use think\facade\Route;

// 火车头采集入库：POST /api/locoy（GET 用于自检，返回插件状态）
Route::post('api/locoy', '\plugins\locoy\Api@index');
Route::get('api/locoy', '\plugins\locoy\Api@index');
