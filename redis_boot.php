<?php

/**
 * Redis 缓存开关引导。
 *
 * 在框架初始化完成、处理请求之前，读取后台「系统配置 → 缓存与 Redis」里的开关：
 * - 关闭：强制回退文件缓存
 * - 开启：切换到 Redis，并使用配置页里的地址/端口/密码/库编号
 *
 * 如果后台还没安装（读不到 ba_config），保持 .env 里的默认驱动不变。
 */
function apply_redis_switch(\think\App $app): void
{
    try {
        $table = (string)env('cache.config_table', 'ba_config');
        $dsn   = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            env('database.hostname', '127.0.0.1'),
            env('database.hostport', '3306'),
            env('database.database', 'duanju')
        );
        $pdo = new \PDO($dsn, (string)env('database.username', 'root'), (string)env('database.password', ''), [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_TIMEOUT => 1,
        ]);
        $stmt = $pdo->query("SELECT `name`, `value` FROM `{$table}` WHERE `group` = 'redis'");
        $rows = $stmt->fetchAll(\PDO::FETCH_KEY_PAIR);
    } catch (\Throwable) {
        return;
    }

    if (!$rows) {
        return;
    }

    $cache   = (array)$app->config->get('cache');
    $enabled = ($rows['redis_enabled'] ?? '0') === '1';
    $prefix  = $cache['stores']['redis']['prefix'] ?? env('cache.prefix', 'duanju:');

    if (!$enabled) {
        $cache['default'] = 'file';
    } else {
        $cache['default']           = 'redis';
        $cache['stores']['redis']   = [
            'type'     => 'redis',
            'host'     => $rows['redis_host'] ?: env('redis.host', '127.0.0.1'),
            'port'     => (int)($rows['redis_port'] ?: env('redis.port', 6379)),
            'password' => $rows['redis_password'] !== '' ? $rows['redis_password'] : null,
            'select'   => (int)($rows['redis_select'] ?: env('redis.select', 0)),
            'timeout'  => 2,
            'prefix'   => $prefix,
        ];
    }

    $app->config->set($cache, 'cache');
}
