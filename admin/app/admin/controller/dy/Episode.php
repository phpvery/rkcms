<?php

namespace app\admin\controller\dy;

use Throwable;
use think\facade\Db;
use app\admin\model\dy\Episode as EpisodeModel;
use app\common\controller\Backend;

/**
 * 短剧分集管理
 */
class Episode extends Backend
{
    /**
     * @var object
     * @phpstan-var EpisodeModel
     */
    protected object $model;

    protected string|array $quickSearchField = 'title';

    protected string|array $defaultSortField = 'id';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new EpisodeModel();
    }

    /**
     * 列表（附加剧名）
     * @throws Throwable
     */
    public function index(): void
    {
        list($where, $alias, $limit, $order) = $this->queryBuilder();
        $res   = $this->model->alias($alias)->where($where)->order($order)->paginate($limit);
        $items = $res->items();

        $dramaMap = Db::table('dj_drama')->column('title', 'id');
        foreach ($items as &$item) {
            $item['drama_title'] = $dramaMap[$item['drama_id']] ?? '-';
        }
        unset($item);

        $this->success('', [
            'list'   => $items,
            'total'  => $res->total(),
            'remark' => get_route_remark(),
        ]);
    }

    /**
     * 批量添加分集：填总集数，自动从起始集补到第 N 集，已存在的集数自动跳过
     * @throws Throwable
     */
    public function addBatch(): void
    {
        $dramaId   = (int) $this->request->post('drama_id', 0);
        $totalEp   = (int) $this->request->post('total_ep', 0);
        $startEp   = (int) $this->request->post('start_ep', 1);
        $freeCount = (int) $this->request->post('free_count', 0);
        $playUrls  = trim((string) $this->request->post('play_url', ''));

        if ($dramaId <= 0) {
            $this->error('请选择所属剧集');
        }
        $drama = Db::table('dj_drama')->where('id', $dramaId)->find();
        if (!$drama) {
            $this->error('剧集不存在');
        }
        if ($totalEp < 1 || $totalEp > 2000) {
            $this->error('总集数需在 1-2000 之间');
        }
        if ($startEp < 1) {
            $startEp = 1;
        }
        if ($startEp > $totalEp) {
            $this->error('起始集数不能大于总集数');
        }
        if ($freeCount < 0) {
            $freeCount = 0;
        }

        $lines = preg_split('/\r\n|\r|\n/', $playUrls, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $lines = array_values(array_filter(array_map('trim', $lines), static fn ($v) => $v !== ''));
        if (count($lines) > 1 && count($lines) !== $totalEp - $startEp + 1) {
            $this->error('播放地址行数（' . count($lines) . '）与本次要添加的集数（' . ($totalEp - $startEp + 1) . '）不一致');
        }
        $urlTemplate = $lines[0] ?? 'demo/demo.mp4';

        $exist = Db::table('dj_episode')->where('drama_id', $dramaId)->column('ep_no');
        $exist = array_map('intval', $exist);

        $now  = time();
        $rows = [];
        foreach (range($startEp, $totalEp) as $i => $epNo) {
            if (in_array($epNo, $exist, true)) {
                continue;
            }
            $url = count($lines) > 1 ? $lines[$i] : str_replace('{ep}', (string) $epNo, $urlTemplate);
            $rows[] = [
                'drama_id' => $dramaId,
                'ep_no'    => $epNo,
                'title'    => '第' . $epNo . '集',
                'play_url' => $url,
                'is_free'  => $epNo <= $freeCount ? 1 : 0,
            ];
        }

        if ($rows) {
            Db::table('dj_episode')->insertAll($rows);
            Db::table('dj_drama')->where('id', $dramaId)->update(['updated_at' => $now]);
        }

        $added   = count($rows);
        $skipped = ($totalEp - $startEp + 1) - $added;
        $this->success('批量添加完成：新增 ' . $added . ' 集' . ($skipped > 0 ? '，跳过已存在 ' . $skipped . ' 集' : ''), [
            'added'   => $added,
            'skipped' => $skipped,
        ]);
    }
}