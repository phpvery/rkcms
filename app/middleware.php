<?php
// 应用中间件
// 多应用模式必须注册 MultiApp，否则路由会按 app\controller\... 解析而报"控制器不存在"。
// SessionInit 必须注册，否则 session('uid') 永远为空（登录状态丢失、兑换会员被踢回登录页）。
return [
    \think\middleware\SessionInit::class,
    \think\app\MultiApp::class,
];
