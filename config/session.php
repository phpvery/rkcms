<?php
// Session 配置（topthink/think-session）
return [
    // session name
    'name'           => 'DUANJUSESSID',
    // SESSION_ID 的提交变量,解决 flash 上传跨域问题
    'var_session_id' => '',
    // 驱动方式 支持 file cache
    'type'           => 'file',
    // 存储连接标识 当 type 使用 cache 时有效
    'store'          => null,
    // 过期时间
    'expire'         => 7200,
    // 前缀
    'prefix'         => 'duanju',
    // 是否自动开启 SESSION
    'auto_start'     => true,
    // httponly 设置
    'httponly'       => true,
    // 是否只允许 https
    'secure'         => false,
    // 同站策略
    'same_site'      => 'lax',
    // 域名
    'domain'         => '',
    // 存储路径（file 驱动用；留空 = 默认 runtime/session 目录）。
    // 注意：这里是"磁盘存储路径"，不是 cookie 的 path！写 '/' 会变成在盘根下建目录。
    'path'           => '',
];
