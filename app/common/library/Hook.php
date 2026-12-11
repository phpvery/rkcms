<?php

namespace app\common\library;

/**
 * 前台钩子中心（配合 plugins/ 目录）
 *
 * 插件 info.json 示例：
 * {
 *   "name": "hello",
 *   "title": "示例插件",
 *   "version": "1.0.0",
 *   "hooks": { "layout.footer": ["plugins\\hello\\Plugin::footer"] }
 * }
 *
 * 模板中：{:hook('layout.footer')} —— 返回所有监听器输出的拼接字符串。
 */
class Hook
{
    /** @var array<string, array<int, callable|array>> */
    protected static array $listeners = [];

    protected static bool $loaded = false;

    /** 加载全部已启用插件的钩子（幂等） */
    public static function load(): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        $state = Plugin::state();
        foreach (glob(Plugin::dir() . '*/info.json') ?: [] as $file) {
            $name = basename(dirname($file));
            if (isset($state[$name]) && !$state[$name]) {
                continue;
            }
            $info = json_decode((string) file_get_contents($file), true);
            if (!is_array($info) || empty($info['hooks'])) {
                continue;
            }
            foreach ((array) $info['hooks'] as $hook => $callbacks) {
                foreach ((array) $callbacks as $cb) {
                    if (!is_string($cb)) {
                        continue;
                    }
                    if (str_contains($cb, '::')) {
                        [$class, $method] = explode('::', $cb, 2);
                        self::addListener((string) $hook, [$class, $method]);
                    } else {
                        self::addListener((string) $hook, $cb);
                    }
                }
            }
        }
    }

    /** 注册监听器 */
    public static function addListener(string $name, callable|array|string $callback): void
    {
        self::$listeners[$name][] = $callback;
    }

    /** 是否存在监听器 */
    public static function has(string $name): bool
    {
        self::load();
        return !empty(self::$listeners[$name]);
    }

    /**
     * 触发钩子，返回所有监听器输出的拼接
     * 监听器返回 false（严格）时会中断后续监听器，便于插件短路。
     */
    public static function listen(string $name, mixed ...$args): string
    {
        self::load();
        $output = '';
        foreach (self::$listeners[$name] ?? [] as $callback) {
            $result = call_user_func_array($callback, $args);
            if ($result === false) {
                break;
            }
            if (is_string($result)) {
                $output .= $result;
            }
        }
        return $output;
    }
}
