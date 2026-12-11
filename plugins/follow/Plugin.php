<?php

namespace plugins\follow;

use app\common\service\DramaShard;
use think\facade\Db;

/**
 * 追更插件
 * 钩子：
 *   drama.actions     详情页「追更」按钮（自带 JS，AJAX 切换）
 *   account.sections  个人中心「我的追更」列表（按剧集最近更新时间排序）
 * AJAX：POST /follow/toggle 参数 drama_id
 */
class Plugin
{
    public static function actions(array $drama = []): string
    {
        $id = (int) ($drama['id'] ?? 0);
        if ($id <= 0) {
            return '';
        }
        $uid    = (int) session('uid');
        $active = $uid > 0 && Db::name('follow')->where('user_id', $uid)->where('drama_id', $id)->count() > 0;
        $boxId  = 'pj-follow-' . $id;
        $url    = duanju_url('/follow/toggle');
        $login  = duanju_url('/login');

        $html  = '<div class="pj-acts" id="' . $boxId . '"><button type="button" class="btn small pj-btn' . ($active ? ' on' : '') . '"'
            . ' data-url="' . htmlspecialchars($url, ENT_QUOTES) . '" data-drama="' . $id . '"'
            . ' data-login="' . htmlspecialchars($login, ENT_QUOTES) . '" aria-pressed="' . ($active ? 'true' : 'false') . '">'
            . ($active ? '已追更' : '追更') . '</button></div>';

        $html .= '<script>(function(){var b=document.querySelector("#' . $boxId . ' .pj-btn");if(!b)return;'
            . 'b.addEventListener("click",function(){if(b.dataset.busy)return;b.dataset.busy="1";'
            . 'fetch(b.dataset.url,{method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:"drama_id="+b.dataset.drama,credentials:"same-origin"})'
            . '.then(function(r){return r.json();}).then(function(j){'
            . 'if(j.code===401){location.href=b.dataset.login+"?back="+encodeURIComponent(location.pathname);return;}'
            . 'if(j.code!==1){alert(j.msg||"操作失败");return;}'
            . 'var on=j.data.active;b.textContent=on?"已追更":"追更";b.classList.toggle("on",on);b.setAttribute("aria-pressed",on?"true":"false");'
            . '}).catch(function(){alert("网络错误");}).then(function(){delete b.dataset.busy;});});})();</script>';

        return $html;
    }

    public static function section($user = []): string
    {
        $uid = (int) session('uid');
        if ($uid <= 0) {
            return '';
        }
        $rows = DramaShard::followList($uid, 20);

        return plugin_view('follow', 'section', ['rows' => $rows, 'total' => count($rows), 'now' => time()]);
    }
}
