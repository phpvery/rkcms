<?php
declare(strict_types=1);

namespace app\index\controller;

use app\BaseController;
use think\facade\View;

/**
 * 前台控制器基类。
 * 注意：如果你的项目里 app\BaseController 不存在（纯 TP8 骨架有），
 * 把父类换成 think\App 注入即可，构造函数逻辑不变。
 */
class Base extends BaseController
{
    /** 当前登录用户是否会员（模板 assign 与控制器逻辑共用；BaseController 没有此属性） */
    protected bool $is_vip = false;

    protected function initialize(): void
    {
        parent::initialize();

        $this->is_vip = \app\common\service\VipService::isVip($this->uid());

        View::assign([
            'site_name'  => (string) config('site.name'),
            'nav_cats'   => nav_categories(),
            'uid'        => $this->uid(),
            'is_vip'     => $this->is_vip,
            'controller' => (string) $this->request->controller(),
        ]);
    }

    protected function uid(): int
    {
        return (int) session('uid');
    }

    /** 未登录直接跳登录页 */
    protected function requireLogin(): int
    {
        $uid = $this->uid();
        if ($uid <= 0) {
            throw new \think\exception\HttpResponseException(
                redirect(duanju_url('/login', ['back' => $this->request->url()]))
            );
        }
        return $uid;
    }
}
