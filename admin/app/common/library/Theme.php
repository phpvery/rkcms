<?php

namespace app\common\library;

/**
 * 轻量主题（模板）管理
 * 目录结构：
 *   themes/{name}/theme.json   主题信息（title/version/description/author）
 *   themes/{name}/view/        全部页面模板
 *   themes/{name}/assets/      主题静态资源
 * 当前主题存 前台项目根 .env 的 [THEME] NAME，前台 config/view.php 读取；切换后立即生效，无需重启。
 */
class Theme
{
    /** 主题根目录：前台 root/themes；后台 root 是 admin/，取上级项目目录 */
    public static function dir(): string
    {
        $root = root_path();
        if (is_dir($root . 'themes')) {
            return $root . 'themes' . DIRECTORY_SEPARATOR;
        }
        $parent = dirname(rtrim($root, DIRECTORY_SEPARATOR)) . DIRECTORY_SEPARATOR . 'themes' . DIRECTORY_SEPARATOR;
        return is_dir($parent) ? $parent : $root . 'themes' . DIRECTORY_SEPARATOR;
    }

    /** 全部主题（含非当前主题） */
    public static function all(): array
    {
        $current = self::current();
        $list    = [];
        foreach (glob(self::dir() . '*', GLOB_ONLYDIR) ?: [] as $dir) {
            $name = basename($dir);
            if (!preg_match('/^[A-Za-z0-9_-]+$/', $name) || !is_dir($dir . DIRECTORY_SEPARATOR . 'view')) {
                continue;
            }
            $infoFile = $dir . DIRECTORY_SEPARATOR . 'theme.json';
            $info     = [];
            if (is_file($infoFile)) {
                $raw  = (string) file_get_contents($infoFile);
                $info = json_decode(ltrim($raw, "\xEF\xBB\xBF"), true) ?: [];
            }
            $list[] = [
                'name'        => $name,
                'title'       => (string) ($info['title'] ?? $name),
                'version'     => (string) ($info['version'] ?? '1.0.0'),
                'author'      => (string) ($info['author'] ?? ''),
                'description' => (string) ($info['description'] ?? ''),
                'screenshot'  => (string) ($info['screenshot'] ?? ''),
                'current'     => $name === $current,
            ];
        }
        usort($list, static fn($a, $b) => strcmp($a['name'], $b['name']));
        return $list;
    }

    /** 当前主题名：直接读前台 .env（后台 admin/ 有自己的 .env，env() 读不到主题配置） */
    public static function current(): string
    {
        $name = self::readEnvName();
        return preg_match('/^[A-Za-z0-9_-]+$/', $name) && is_dir(self::dir() . $name . DIRECTORY_SEPARATOR . 'view')
            ? $name
            : 'default';
    }

    /** 主题是否存在 */
    public static function exists(string $name): bool
    {
        return preg_match('/^[A-Za-z0-9_-]+$/', $name) === 1
            && is_dir(self::dir() . $name . DIRECTORY_SEPARATOR . 'view');
    }

    /** 切换主题：改写 .env 的 [THEME] NAME（行级替换，保留其余内容） */
    public static function setCurrent(string $name): bool
    {
        if (!self::exists($name)) {
            return false;
        }
        $envFile = self::envFile();
        if (!is_file($envFile) || !is_writable($envFile)) {
            return false;
        }
        $content = (string) file_get_contents($envFile);
        $lines   = preg_split('/\r\n|\n|\r/', $content);
        $inTheme = false;
        $done    = false;
        foreach ($lines as $i => $line) {
            $trim = trim($line);
            if ($trim === '[THEME]') {
                $inTheme = true;
                continue;
            }
            if ($inTheme) {
                if ($trim !== '' && $trim[0] === '[') {
                    break; // 进入下一段
                }
                if (preg_match('/^\s*NAME\s*=/', $line)) {
                    $lines[$i] = 'NAME = ' . $name;
                    $done      = true;
                    break;
                }
            }
        }
        if (!$done) {
            return false;
        }
        $new = implode("\r\n", $lines);
        if (file_put_contents($envFile, $new) === false) {
            return false;
        }
        // 热更新当前进程环境，列表页立即反映
        $_ENV['THEME'] = array_merge((array) ($_ENV['THEME'] ?? []), ['NAME' => $name]);
        return true;
    }

    /** 读取 .env 的 [THEME] NAME */
    private static function readEnvName(): string
    {
        $envFile = self::envFile();
        if (!is_file($envFile)) {
            return 'default';
        }
        $lines   = preg_split('/\r\n|\n|\r/', (string) file_get_contents($envFile));
        $inTheme = false;
        foreach ($lines as $line) {
            $trim = trim($line);
            if ($trim === '[THEME]') {
                $inTheme = true;
                continue;
            }
            if ($inTheme) {
                if ($trim !== '' && $trim[0] === '[') {
                    break;
                }
                if (preg_match('/^\s*NAME\s*=\s*(\S+)/', $line, $m)) {
                    return $m[1];
                }
            }
        }
        return 'default';
    }

    /** .env 位置：始终取主题目录的上级（即前台项目根 .env） */
    public static function envFile(): string
    {
        return dirname(rtrim(self::dir(), DIRECTORY_SEPARATOR)) . DIRECTORY_SEPARATOR . '.env';
    }
}
