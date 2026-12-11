<?php

namespace app\admin\controller;

use think\facade\Db;
use app\common\controller\Backend;

class Dashboard extends Backend
{
    public function initialize(): void
    {
        parent::initialize();
    }

    public function index(): void
    {
        $now   = time();
        $today = strtotime('today');

        $stats = [
            'drama'      => (int)Db::table('dj_drama')->count(),
            'episode'    => (int)Db::table('dj_episode')->count(),
            'user'       => (int)Db::table('dj_user')->count(),
            'card_unused' => (int)Db::table('dj_card')->where('status', 0)->count(),
            'user_today' => (int)Db::table('dj_user')->where('created_at', '>=', $today)->count(),
        ];

        $labels = $regSeries = $redeemSeries = [];
        for ($i = 6; $i >= 0; $i--) {
            $dayStart = strtotime("-$i day", $today);
            $dayEnd   = $dayStart + 86400;
            $labels[]     = date('m-d', $dayStart);
            $regSeries[]  = (int)Db::table('dj_user')->whereBetween('created_at', [$dayStart, $dayEnd - 1])->count();
            $redeemSeries[] = (int)Db::table('dj_card')->where('status', 1)->whereBetween('used_at', [$dayStart, $dayEnd - 1])->count();
        }

        $recentUsers = Db::table('dj_user')
            ->field('id,username,nickname,created_at,vip_expire_at,vip_forever')
            ->order('id', 'desc')->limit(5)->select()->toArray();
        foreach ($recentUsers as &$u) {
            $u['time_text'] = $u['created_at'] ? date('Y-m-d H:i', $u['created_at']) : '-';
            $u['vip_text']  = $u['vip_forever'] ? '永久会员' : ($u['vip_expire_at'] > $now ? '会员' : '普通');
        }
        unset($u);

        $categoryData = [];
        $cats = Db::table('dj_category')->field('id,name')->where('status', 1)->order('sort', 'desc')->select()->toArray();
        foreach ($cats as $c) {
            $count = (int)Db::table('dj_drama')->where('category_id', $c['id'])->count();
            if ($count > 0) {
                $categoryData[] = ['name' => $c['name'], 'value' => $count];
            }
        }

        $this->success('', [
            'remark'      => get_route_remark(),
            'stats'       => $stats,
            'growth'      => [
                'labels'   => $labels,
                'register' => $regSeries,
                'redeem'   => $redeemSeries,
            ],
            'recentUsers' => $recentUsers,
            'categories'  => $categoryData,
        ]);
    }
}
