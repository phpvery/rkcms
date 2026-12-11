<?php
// 缓存：文件缓存足够，短剧站的热点是列表页，命中缓存即可
return [
    'default' => env('cache.driver', 'file'),

    'stores'  => [
        'file' => [
            'type'       => 'File',
            'path'       => '',
            'prefix'     => '',
            'expire'     => 0,
            'tag_prefix' => 'tag:',
            'serialize'  => [],
        ],
        // 有 Redis 时把 default 改成 redis 即可，其余不动
        'redis' => [
            'type'       => 'redis',
            'host'       => env('redis.host', '127.0.0.1'),
            'port'       => env('redis.port', 6379),
            'password'   => env('redis.password', ''),
            'select'     => 0,
            'timeout'    => 0,
            'expire'     => 0,
            'persistent' => false,
            'prefix'     => env('cache.prefix', 'duanju:'),
            'tag_prefix' => 'tag:',
            'serialize'  => [],
        ],
    ],
];
