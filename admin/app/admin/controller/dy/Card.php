<?php

namespace app\admin\controller\dy;

use Throwable;
use app\admin\model\dy\Card as CardModel;
use app\common\controller\Backend;

/**
 * 卡密管理
 */
class Card extends Backend
{
    /**
     * @var object
     * @phpstan-var CardModel
     */
    protected object $model;

    protected string|array $quickSearchField = 'card_no';

    protected string|array $defaultSortField = 'id';

    private const CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new CardModel();
    }

    /**
     * 批量生成卡密
     * 参数：count 数量（1-200）、days 天数、type 1=月卡 2=年卡
     * @throws Throwable
     */
    public function generate(): void
    {
        if (!$this->request->isPost()) {
            $this->error(__('Parameter error'));
        }

        $count = max(1, min(200, (int)$this->request->post('count', 10)));
        $days  = max(1, min(3650, (int)$this->request->post('days', 30)));
        $type  = (int)$this->request->post('type', 1);
        if (!in_array($type, [1, 2, 3], true)) {
            $type = 1;
        }
        if ($type === 3) {
            $days = 0;
        }
        $batch = date('YmdHis') . mt_rand(100, 999);

        $existNos = $this->model->column('card_no');
        $rows     = [];
        $tries    = 0;
        while (count($rows) < $count && $tries < $count * 20) {
            $tries++;
            $no = $this->randomStr(12);
            if (in_array($no, $existNos, true) || isset($rows[$no])) {
                continue;
            }
            $rows[$no] = [
                'batch_no'   => $batch,
                'card_no'    => $no,
                'type'       => $type,
                'days'       => $days,
                'status'     => 0,
                'used_by'    => 0,
                'used_at'    => 0,
                'expire_at'  => 0,
                'created_at' => time(),
            ];
        }

        if (!$rows) {
            $this->error(__('No rows were added'));
        }

        $this->model->saveAll(array_values($rows));
        $this->success(__('Added successfully'), [
            'batch' => $batch,
            'count' => count($rows),
        ]);
    }

    private function randomStr(int $len): string
    {
        $chars = self::CHARS;
        $max   = strlen($chars) - 1;
        $str   = '';
        for ($i = 0; $i < $len; $i++) {
            $str .= $chars[random_int(0, $max)];
        }
        return $str;
    }
}
