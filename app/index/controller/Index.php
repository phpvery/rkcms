<?php
declare(strict_types=1);

namespace app\index\controller;

use app\common\service\DramaShard;
use think\facade\Db;
use think\facade\View;

class Index extends Base
{
    private const CARD_FIELDS = 'd.id,d.category_id,d.title,d.subtitle,d.cover,d.total_ep,d.is_vip,d.free_ep,d.views';

    public function index()
    {
        // 首页数据实时查询（剧集/分集在后台改动后立即生效，不做页面缓存）
        // 短剧表按 5000 部一个分表，这里用 DramaShard 做跨表 UNION 查询
        $data = [
            'latest' => DramaShard::select(['status' => 1], 'd.updated_at DESC, d.id DESC', 0, 12, self::CARD_FIELDS),
            'hot'    => DramaShard::select(['status' => 1], 'd.views DESC, d.id DESC', 0, 12, self::CARD_FIELDS),
            'cats'   => Db::name('category')->where('status', 1)
                ->order('sort', 'desc')->field('id,name')->select()->toArray(),
        ];

        View::assign($data);
        return view();
    }

    public function search()
    {
        $kw   = trim((string) $this->request->get('kw', ''));
        $list = [];

        if ($kw !== '' && mb_strlen($kw) <= 20) {
            $list = DramaShard::select(['status' => 1, 'kw' => $kw], 'd.updated_at DESC, d.id DESC', 0, 30, self::CARD_FIELDS);
        }

        View::assign(['kw' => $kw, 'list' => $list]);
        return view();
    }
}
