<?php

namespace app\admin\controller;

use app\common\controller\Backend;
use app\common\library\Plugin as PluginManager;

/**
 * 插件管理（启用/停用 plugins/ 下的插件）
 * 插件放在项目根目录 plugins/{name}/，info.json 声明信息与钩子
 */
class Plugin extends Backend
{
    /**
     * 列表
     */
    public function index(): void
    {
        $this->success('', ['list' => PluginManager::all()]);
    }

    /**
     * 启停
     */
    public function toggle(): void
    {
        $name    = (string) $this->request->param('name', '');
        $enabled = (bool) $this->request->param('enabled', true);

        if (!PluginManager::exists($name)) {
            $this->error('插件不存在：' . $name);
        }
        if (!PluginManager::setEnabled($name, $enabled)) {
            $this->error('保存启停状态失败，请检查 plugins 目录写权限');
        }
        $this->success($enabled ? '已启用' : '已停用');
    }
}
