<?php
// 模板配置：think-template（topthink/think-view）
// 模板（主题）目录：themes/{NAME}/view，资源：themes/{NAME}/assets
// 切换主题：.env 的 [THEME] NAME = default，或后台「系统配置 → 模板」写入（见 README）

$theme = (string) env('theme.name', 'default');
if (!preg_match('/^[A-Za-z0-9_-]+$/', $theme) || !is_dir(root_path() . 'themes' . DIRECTORY_SEPARATOR . $theme . DIRECTORY_SEPARATOR . 'view')) {
    $theme = 'default';
}

return [
    // 模板引擎类型
    'type'         => 'Think',
    // 默认模板渲染规则：1 解析为小写+下划线 2 全部转换小写 3 保持操作方法
    'auto_rule'    => 1,
    // 模板目录：themes/{theme}/view
    'view_path'    => root_path() . 'themes' . DIRECTORY_SEPARATOR . $theme . DIRECTORY_SEPARATOR . 'view' . DIRECTORY_SEPARATOR,
    // 当前主题名（供 theme_asset() 等使用）
    'theme_name'   => $theme,
    // 模板目录名（构造 view_path 时被忽略，保留兼容）
    'view_dir_name' => 'view',
    // 模板后缀
    'view_suffix'  => 'html',
    // 模板文件名分隔符
    'view_depr'    => DIRECTORY_SEPARATOR,
    // 模板引擎普通标签开始标记
    'tpl_begin'    => '{',
    // 模板引擎普通标签结束标记
    'tpl_end'      => '}',
    // 标签库标签开始标记
    'taglib_begin' => '{',
    // 标签库标签结束标记
    'taglib_end'   => '}',
    // 模板缓存
    'tpl_cache'    => true,
    // 模板缓存路径（空=默认 runtime）
    'tpl_cache_path' => '',
];
