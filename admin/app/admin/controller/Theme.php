<?php

namespace app\admin\controller;

use app\common\controller\Backend;
use app\common\library\Theme as ThemeManager;

/**
 * 模板（主题）管理
 * 主题放在项目根目录 themes/{name}/，theme.json 声明信息，view/ 放模板
 * 切换主题 = 改写 .env 的 [THEME] NAME，前台立即生效
 */
class Theme extends Backend
{
    /**
     * 列表
     */
    public function index(): void
    {
        $this->success('', [
            'list'    => ThemeManager::all(),
            'current' => ThemeManager::current(),
        ]);
    }

    /**
     * 切换主题
     */
    public function switch(): void
    {
        $name = (string) $this->request->param('name', '');
        if (!ThemeManager::exists($name)) {
            $this->error('主题不存在：' . $name);
        }
        if ($name === ThemeManager::current()) {
            $this->success('当前已是该主题');
        }
        if (!ThemeManager::setCurrent($name)) {
            $this->error('切换失败：无法写入 .env（检查文件权限，或 [THEME] 段缺少 NAME）');
        }
        // 清模板编译缓存，避免新旧主题模板混用
        $temp = runtime_path() . 'temp' . DIRECTORY_SEPARATOR;
        foreach (glob($temp . '*.php') ?: [] as $f) {
            @unlink($f);
        }
        $this->success('已切换为：' . $name);
    }
}
