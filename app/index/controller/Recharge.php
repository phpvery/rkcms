<?php
declare(strict_types=1);

namespace app\index\controller;

use app\common\service\CardService;
use app\common\service\VipService;
use think\exception\HttpException;
use think\facade\Db;
use think\facade\View;

class Recharge extends Base
{
    public function index()
    {
        return $this->render();
    }

    public function redeem()
    {
        $uid = $this->requireLogin();
        if (!$this->request->isPost()) {
            throw new HttpException(405);
        }
        if (hit('redeem:' . $this->request->ip(), 10, 60)) {
            return $this->render(['ok' => false, 'msg' => '操作太频繁，请稍后再试']);
        }

        $cardNo = trim((string) $this->request->post('card_no'));

        try {
            $result = CardService::redeem($uid, $cardNo, $this->request->ip());
            $msg = $result['type'] === CardService::TYPE_FOREVER
                ? '充值成功，已开通永久会员'
                : '充值成功，会员延长 ' . $result['days'] . ' 天，' . VipService::text($result['expire_at']);
            return $this->render(['ok' => true, 'msg' => $msg]);
        } catch (\RuntimeException $e) {
            return $this->render(['ok' => false, 'msg' => $e->getMessage()]);
        }
    }

    private function render(array $extra = [])
    {
        $uid  = $this->uid();
        $user = $uid > 0 ? Db::name('user')->where('id', $uid)->find() : null;

        $logs = [];
        if ($uid > 0) {
            $rows = Db::name('card_log')->where('user_id', $uid)->order('id', 'desc')->limit(20)->select()->toArray();
            foreach ($rows as $r) {
                $type   = (int) $r['type'];
                $logs[] = [
                    'card_no'     => (string) $r['card_no'],
                    'type_text'   => CardService::typeName($type),
                    'amount_text' => $type === CardService::TYPE_FOREVER ? '永久' : '+' . (int) $r['days'] . ' 天',
                    'time_text'   => date('Y-m-d H:i', (int) $r['created_at']),
                ];
            }
        }

        View::assign(array_merge([
            'user'     => $user,
            'vip_text' => VipService::text((int) ($user['vip_expire_at'] ?? 0), (int) ($user['vip_forever'] ?? 0) === 1),
            'logs'     => $logs,
            'ok'       => true,
            'msg'      => '',
        ], $extra));

        // 固定渲染 recharge/index.html：默认 view() 会按当前 action 找 recharge/redeem.html
        return view('index');
    }
}
