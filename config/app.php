<?php
// 应用配置
return [
    // 应用地址
    'app_host'         => env('app.host', ''),
    // 应用的命名空间
    'app_namespace'    => '',
    // 是否启用路由
    'with_route'       => true,
    // 默认应用
    'default_app'      => 'index',
    // 应用快速访问：URL 第一段不是真实应用目录时，交给默认应用按完整 pathinfo 路由
    // 没有这一项，/drama/1 会被当成"应用 drama"，直接 404
    'app_express'      => true,
    // 默认时区
    'default_timezone' => env('app.default_timezone', 'Asia/Shanghai'),

    // 应用映射（自行配置）
    'app_map'          => [],
    // 域名绑定（自行配置）
    'domain_bind'      => [],
    // 禁止URL访问的应用列表（自行配置）
    'deny_app_list'    => [],

    // 异常页面的模板文件
    'exception_tmpl'   => app()->getThinkPath() . 'tpl/think_exception.tpl',

    // 错误显示信息，非调试模式有效
    'error_message'    => '页面错误！请稍后再试～',
    // 显示错误信息
    'show_error_msg'   => false,
];
