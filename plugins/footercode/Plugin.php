<?php

namespace plugins\footercode;

/**
 * 尾部代码插件（示例插件 hello 的更名版）
 * 钩子：layout.footer → 输出「尾部代码」内容，内容存 data.json，
 * 可在后台 常规管理 → 尾部代码 页面直接编辑，保存后前台立即生效。
 * 支持 HTML / JS / 统计脚本等任意代码。
 */
class Plugin
{
    public static function footer(): string
    {
        $data = self::data();
        $html = trim((string) ($data['content'] ?? ''));
        if ($html === '') {
            return '';
        }

        return '<div class="pj-footercode">' . $html . '</div>';
    }

    /** 读取插件配置 */
    public static function data(): array
    {
        $file = __DIR__ . DIRECTORY_SEPARATOR . 'data.json';
        if (!is_file($file)) {
            return [];
        }
        $raw = (string) file_get_contents($file);
        $arr = json_decode(ltrim($raw, "\xEF\xBB\xBF"), true);
        return is_array($arr) ? $arr : [];
    }

    /** 保存插件配置 */
    public static function save(array $data): bool
    {
        $file = __DIR__ . DIRECTORY_SEPARATOR . 'data.json';
        return file_put_contents(
            $file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
        ) !== false;
    }
}
