<?php
declare(strict_types=1);

namespace app\index\controller;

use app\common\service\DramaShard;
use think\facade\Db;
use think\facade\View;

class Browse extends Base
{
    private const CARD_FIELDS = 'd.id,d.category_id,d.title,d.subtitle,d.cover,d.total_ep,d.is_vip,d.free_ep,d.views';

    public function index()
    {
        $cid   = (int) $this->request->param('cid', 0);
        $page  = max(1, (int) $this->request->param('page', 1));
        $size  = (int) config('site.page_size');

        $where = ['status' => 1];
        if ($cid > 0) {
            $where['category_id'] = $cid;
        }

        // 多取一条用来判断还有没有下一页，省掉一次 count(*)
        $rows = DramaShard::select($where, 'd.updated_at DESC, d.id DESC', ($page - 1) * $size, $size + 1, self::CARD_FIELDS);

        $hasNext = count($rows) > $size;
        $list    = array_slice($rows, 0, $size);

        $cat = $cid > 0 ? Db::name('category')->where('id', $cid)->find() : null;

        // 分类模板：空=竖图（默认），landscape=横图
        $tpl = ($cat && (string) ($cat['tpl'] ?? '') === 'landscape') ? 'landscape' : '';

        View::assign([
            'list'     => $list,
            'cid'      => $cid,
            'cat'      => $cat,
            'page'     => $page,
            'has_next' => $hasNext,
            'has_prev' => $page > 1,
            'tpl'      => $tpl,
        ]);

        return $tpl === 'landscape' ? view('landscape') : view();
    }
}
