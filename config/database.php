<?php
// 数据库配置：全部从 .env 的 [DATABASE] 段读取
return [
    'default'         => env('database.driver', 'mysql'),
    'time_query'      => false,

    'connections'     => [
        'mysql' => [
            'type'            => env('database.type', 'mysql'),
            'hostname'        => env('database.hostname', '127.0.0.1'),
            'database'        => env('database.database', ''),
            'username'        => env('database.username', 'root'),
            'password'        => env('database.password', ''),
            'hostport'        => env('database.hostport', '3306'),
            'params'          => [],
            'charset'         => env('database.charset', 'utf8mb4'),
            'prefix'          => env('database.prefix', ''),
            'deploy'          => 0,
            'rw_separate'     => false,
            'master_num'      => 1,
            'slave_no'        => '',
            'fields_strict'   => true,
            'break_reconnect' => true,
            'trigger_sql'     => true,
            'fields_cache'    => false,
            'schema_cache_path' => '',
        ],
    ],
];
