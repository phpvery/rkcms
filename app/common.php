<?php
// 全站公用函数，模板里可直接调用

use think\facade\Cache;

// 插件类自动加载：plugins/hello/Plugin.php => plugins\hello\Plugin
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'plugins\\')) {
        $file = root_path() . str_replace('\\', '/', $class) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

if (!function_exists('cover_url')) {
    /**
     * 封面相对路径 -> 可访问地址。
     * 优先级：绝对地址原样 -> 本地降级目录 -> FTP 图床域名 -> 视频 CDN。
     */
    function cover_url(string $path, string $default = '/static/img/cover.svg'): string
    {
        $path = trim($path);
        if ($path === '') {
            return $default;
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        if (str_starts_with($path, '/uploads/')) {
            return $path;
        }

        $base = rtrim((string) (config('ftp.url') ?: config('site.cdn')), '/');
        return $base === '' ? '/' . ltrim($path, '/') : $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('duanju_url')) {
    function duanju_url(string $path, array $params = []): string
    {
        $base = rtrim((string) config('site.base_url'), '/');
        $url  = $base . '/' . ltrim($path, '/');
        return $params ? $url . '?' . http_build_query($params) : $url;
    }
}

if (!function_exists('nav_categories')) {
    /** 导航分类，10 分钟缓存，后台改分类时清 cache('nav_cats') */
    function nav_categories(): array
    {
        return Cache::remember('nav_cats', static function () {
            return \think\facade\Db::name('category')
                ->where('status', 1)
                ->order('sort', 'desc')
                ->field('id,name')
                ->select()
                ->toArray();
        }, 600);
    }
}

if (!function_exists('hit')) {
    /** 轻量计数限流：命中返回 true（表示超限） */
    function hit(string $key, int $limit, int $ttl = 60): bool
    {
        $key = 'hit:' . $key;
        $n   = (int) Cache::get($key, 0) + 1;
        Cache::set($key, $n, $ttl);
        return $n > $limit;
    }
}


if (!function_exists('theme_name')) {
    /** 当前主题名（config/view.php 已校验目录存在，非法回退 default） */
    function theme_name(): string
    {
        return (string) \think\facade\Config::get('view.theme_name', 'default');
    }
}

if (!function_exists('theme_asset')) {
    /** 主题资源 URL：theme_asset('css/site.css') => /themes/default/assets/css/site.css */
    function theme_asset(string $path = ''): string
    {
        return '/themes/' . theme_name() . '/assets/' . ltrim($path, '/');
    }
}

if (!function_exists('hook')) {
    /** 执行插件钩子，返回所有监听器输出拼接（模板：{:hook('layout.footer')}） */
    function hook(string $name, ...$args): string
    {
        return \app\common\library\Hook::listen($name, ...$args);
    }
}

if (!function_exists('plugin_view')) {
    /** 渲染插件自带模板：plugin_view('hello', 'hello', [...]) */
    function plugin_view(string $plugin, string $template, array $data = []): string
    {
        $base = root_path() . 'plugins' . DIRECTORY_SEPARATOR . $plugin . DIRECTORY_SEPARATOR . 'view' . DIRECTORY_SEPARATOR;
        $engine = new \think\Template([
            'view_path'   => $base,
            'view_suffix' => 'html',
            'cache_path'  => runtime_path() . 'plugin' . DIRECTORY_SEPARATOR . $plugin . DIRECTORY_SEPARATOR,
        ]);
        // think-template v3 的 fetch() 直接输出，这里用输出缓冲取回字符串
        ob_start();
        try {
            $engine->fetch($template, $data);
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}

if (!function_exists('ba_config')) {
    /**
     * 读取后台「系统配置」里的配置项（ba_config 表，前缀固定 ba_）。
     * 前台应用不直接依赖后台模型，这里轻量读取并做进程内记忆。
     */
    function ba_config(string $name, mixed $default = null): mixed
    {
        static $cache = [];
        if (array_key_exists($name, $cache)) {
            return $cache[$name];
        }
        try {
            $row = \think\facade\Db::table('ba_config')->where('name', $name)->find();
            $cache[$name] = $row ? $row['value'] : $default;
        } catch (\Throwable $e) {
            $cache[$name] = $default;
        }
        return $cache[$name];
    }
}

if (!function_exists('captcha_enabled')) {
    /**
     * 验证码分场景开关（后台 系统配置 → 验证码 里分别控制）
     * @param string $scene register=会员注册 front_login=前台登录 admin_login=后台登录
     */
    function captcha_enabled(string $scene = 'front_login'): bool
    {
        $map = [
            'register'    => 'captcha_register',
            'login'       => 'captcha_front_login',
            'front_login' => 'captcha_front_login',
            'admin'       => 'captcha_admin_login',
            'admin_login' => 'captcha_admin_login',
        ];
        return (int) ba_config($map[$scene] ?? $scene, 1) === 1;
    }
}

if (!function_exists('captcha_new')) {
    /** 生成 4 位验证码写入 session，3 分钟有效 */
    function captcha_new(): string
    {
        $pool = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $code = '';
        for ($i = 0; $i < 4; $i++) {
            $code .= $pool[random_int(0, strlen($pool) - 1)];
        }
        session('captcha_code', $code);
        session('captcha_time', time());
        return $code;
    }
}

if (!function_exists('captcha_check')) {
    /** 校验验证码：不区分大小写，3 分钟过期，校验后即销毁防重放 */
    function captcha_check(string $input): bool
    {
        $code = strtoupper(trim((string) session('captcha_code')));
        $time = (int) session('captcha_time');
        // 校验一次就销毁，防重放；不再往 runtime 写调试日志（曾把 session_id/cookie/验证码落盘）
        session('captcha_code', null);
        session('captcha_time', null);
        if ($code === '' || trim($input) === '') {
            return false;
        }
        if (time() - $time > 180) {
            return false;
        }
        return hash_equals($code, strtoupper(trim($input)));
    }
}