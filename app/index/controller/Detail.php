<?php
declare(strict_types=1);

namespace app\index\controller;

use app\common\service\DramaShard;
use think\exception\HttpException;
use think\facade\Db;
use think\facade\View;

class Detail extends Base
{
    private const CARD_FIELDS = 'd.id,d.category_id,d.title,d.subtitle,d.cover,d.total_ep,d.is_vip,d.free_ep,d.views';

    public function index()
    {
        $id = (int) $this->request->param('id');

        $drama = DramaShard::find($id);
        if (!$drama || (int) $drama['status'] !== 1) {
            throw new HttpException(404, '短剧不存在');
        }

        // 浏览量：直接自增，不做精确统计
        DramaShard::incViews($id);

        $episodes = Db::name('episode')
            ->where('drama_id', $id)
            ->field('id,ep_no,title,is_free')
            ->order('ep_no', 'asc')
            ->select()
            ->toArray();

        // 内容页模板跟随所属分类：空=竖图（默认），landscape=横图
        $catTpl = (string) Db::name('category')->where('id', (int) $drama['category_id'])->value('tpl');

        $freeEp = max(0, (int) $drama['free_ep']);
        $isVip  = (int) $drama['is_vip'] === 1;

        foreach ($episodes as &$ep) {
            $ep['free'] = !$isVip || (int) $ep['is_free'] === 1 || (int) $ep['ep_no'] <= $freeEp;
        }
        unset($ep);

        // 同分类推荐（跨分表查询，按浏览量排序）
        $related = DramaShard::select(
            ['status' => 1, 'category_id' => (int) $drama['category_id'], 'exclude_id' => $id],
            'd.views DESC, d.id DESC',
            0,
            6,
            self::CARD_FIELDS
        );

        View::assign([
            'drama'    => $drama,
            'episodes' => $episodes,
            'related'  => $related,
            'can_all'  => !$isVip || $this->is_vip,
            'cat_tpl'  => $catTpl,
        ]);

        return $catTpl === 'landscape' ? view('landscape') : view();
    }
}
