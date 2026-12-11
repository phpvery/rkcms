<?php
// 日志配置：默认文件记录
return [
    'default'  => env('log.channel', 'file'),
    'channels' => [
        'file' => [
            'type'        => 'File',
            'path'        => '',
            'level'       => [],
            'apart_level' => [],
            'max_files'   => 30,
            'json'        => false,
            'processor'   => null,
            'close'       => false,
            'format'      => '[%s][%s] %s',
            'realtime_write' => false,
        ],
    ],
];
