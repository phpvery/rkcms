<?php
declare(strict_types=1);

namespace app\index\controller;

use app\common\service\VideoUrl;
use app\common\service\VipService;
use app\common\service\DramaShard;
use think\exception\HttpException;
use think\facade\Db;
use think\facade\View;

class Play extends Base
{
    public function index()
    {
        $id    = (int) $this->request->param('id');
        $epNo  = max(1, (int) $this->request->param('ep', 1));

        $drama = DramaShard::find($id);
        if ($drama && (int) $drama['status'] !== 1) {
            $drama = null;
        }
        if (!$drama) {
            throw new HttpException(404, '短剧不存在');
        }

        $episodes = Db::name('episode')
            ->where('drama_id', $id)
            ->field('id,ep_no,title,is_free,play_url')
            ->order('ep_no', 'asc')
            ->select()
            ->toArray();

        if (!$episodes) {
            throw new HttpException(404, '还没有剧集');
        }

        $current = null;
        foreach ($episodes as $e) {
            if ((int) $e['ep_no'] === $epNo) {
                $current = $e;
                break;
            }
        }
        if (!$current) {
            $current = $episodes[0];
            $epNo    = (int) $current['ep_no'];
        }

        $uid    = $this->uid();
        $isVip  = VipService::isVip($uid);
        $isVipDrama = (int) $drama['is_vip'] === 1;

        // 服务端判定，前端只负责展示，避免改个参数就白看
        $free    = !$isVipDrama || (int) $current['is_free'] === 1 || $epNo <= (int) $drama['free_ep'];
        $allowed = $free || $isVip;

        $playUrl = $allowed ? VideoUrl::sign((string) $current['play_url'], 900, $uid) : '';

        if ($allowed) {
            Db::name('episode')->where('id', $current['id'])->inc('views')->update();
            if ($uid > 0) {
                $this->saveHistory($uid, $id, $current);
            }
        }

        $prev = 0;
        $next = 0;
        foreach ($episodes as $e) {
            if ((int) $e['ep_no'] === $epNo - 1) {
                $prev = $epNo - 1;
            }
            if ((int) $e['ep_no'] === $epNo + 1) {
                $next = $epNo + 1;
            }
        }

        View::assign([
            'drama'    => $drama,
            'current'  => $current,
            'ep_no'    => $epNo,
            'play_url' => $playUrl,
            'allowed'  => $allowed,
            'free'     => $free,
            'prev'     => $prev,
            'next'     => $next,
            'ep_count' => count($episodes),
        ]);

        return view();
    }

    private function saveHistory(int $uid, int $dramaId, array $ep): void
    {
        Db::name('history')->replace()->insert([
            'user_id'    => $uid,
            'drama_id'   => $dramaId,
            'ep_id'      => (int) $ep['id'],
            'ep_no'      => (int) $ep['ep_no'],
            'position'   => 0,
            'updated_at' => time(),
        ]);
    }
}
