<?php
// 路由配置
return [
    // 是否开启路由
    'url_route_on'           => true,
    // 是否强制使用路由
    'url_route_must'         => false,
    // 合并路由规则
    'route_rule_merge'       => false,
    // 路由是否完全匹配
    'route_complete_match'   => true,
    // 是否开启路由懒解析
    'url_lazy_route'         => false,
    // 是否去除 URL 末尾的 /
    'url_html_suffix'        => 'html',
    // 默认的路由变量规则
    'default_route_pattern'  => '[\w\.]+',
    // URL 伪静态后缀
    'url_common_param'       => true,
    // 是否开启多语言
    'route_check_cache'      => false,
    // pathinfo 分隔符
    'pathinfo_depr'          => '/',
    // 控制器层（目录）名
    'controller_layer'       => 'controller',
    // 空控制器名
    'empty_controller'       => 'Error',
    // 默认控制器名
    'default_controller'     => 'Index',
    // 默认操作名
    'default_action'         => 'index',
    // 操作方法后缀
    'action_suffix'          => '',
    // 控制器类后缀
    'controller_suffix'      => '',
    // 是否使用控制器前缀（控制器名作为方法前缀）
    'use_action_prefix'      => false,
];
