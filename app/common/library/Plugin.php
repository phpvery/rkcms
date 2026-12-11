<?php

namespace app\common\library;

/**
 * 轻量插件系统
 * 目录结构：
 *   plugins/{name}/info.json    插件信息 + 钩子声明（hooks: {"钩子名": ["类::方法", ...]}）
 *   plugins/{name}/Plugin.php   插件入口类（命名空间 plugins\{name}）
 *   plugins/{name}/view/        插件自带模板（plugin_view() 渲染）
 *   plugins/enabled.json        启停状态（{插件名: true|false}，缺省为启用）
 *
 * 前台模板里用 {:hook('layout.footer')} 输出钩子内容；后台「插件管理」页可启停。
 */
class Plugin
{
    /** 插件根目录：前台 root/plugins；后台 root 是 admin/，取上级项目目录 */
    public static function dir(): string
    {
        $root = root_path();
        if (is_dir($root . 'plugins')) {
            return $root . 'plugins' . DIRECTORY_SEPARATOR;
        }
        $parent = dirname(rtrim($root, DIRECTORY_SEPARATOR)) . DIRECTORY_SEPARATOR . 'plugins' . DIRECTORY_SEPARATOR;
        return is_dir($parent) ? $parent : $root . 'plugins' . DIRECTORY_SEPARATOR;
    }

    /** 全部插件（含停用） */
    public static function all(): array
    {
        $list = [];
        foreach (glob(self::dir() . '*', GLOB_ONLYDIR) ?: [] as $dir) {
            $name = basename($dir);
            $infoFile = $dir . DIRECTORY_SEPARATOR . 'info.json';
            if (!is_file($infoFile)) {
                continue;
            }
            $raw  = (string) file_get_contents($infoFile);
            $info = json_decode(ltrim($raw, "\xEF\xBB\xBF"), true) ?: [];
            $list[] = [
                'name'        => $name,
                'title'       => (string) ($info['title'] ?? $name),
                'version'     => (string) ($info['version'] ?? '1.0.0'),
                'author'      => (string) ($info['author'] ?? ''),
                'description' => (string) ($info['description'] ?? ''),
                'hooks'       => array_keys((array) ($info['hooks'] ?? [])),
                'enabled'     => self::isEnabled($name),
            ];
        }
        usort($list, static fn($a, $b) => strcmp($a['name'], $b['name']));
        return $list;
    }

    /** 启停状态表 */
    public static function state(): array
    {
        $file = self::dir() . 'enabled.json';
        if (!is_file($file)) {
            return [];
        }
        $raw   = (string) file_get_contents($file);
        $state = json_decode(ltrim($raw, "\xEF\xBB\xBF"), true);
        return is_array($state) ? $state : [];
    }

    /** 插件是否启用（默认启用） */
    public static function isEnabled(string $name): bool
    {
        return (bool) (self::state()[$name] ?? true);
    }

    /** 设置启停 */
    public static function setEnabled(string $name, bool $enabled): bool
    {
        $state         = self::state();
        $state[$name]  = $enabled;
        return file_put_contents(
            self::dir() . 'enabled.json',
            json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        ) !== false;
    }

    /** 插件目录是否存在（防路径穿越） */
    public static function exists(string $name): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9_-]+$/', $name) && is_dir(self::dir() . $name);
    }
}
