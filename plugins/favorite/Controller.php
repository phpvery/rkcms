<?php

namespace plugins\favorite;

use app\common\service\DramaShard;
use think\facade\Db;

/** 收藏切换接口：POST /fav/toggle */
class Controller
{
    public function toggle()
    {
        $request = request();
        if (!$request->isPost()) {
            return json(['code' => 0, 'msg' => '请求方式错误', 'data' => null]);
        }
        $uid = (int) session('uid');
        if ($uid <= 0) {
            return json(['code' => 401, 'msg' => '请先登录', 'data' => null]);
        }
        if (hit('fav:' . $uid, 30, 60)) {
            return json(['code' => 0, 'msg' => '操作太频繁，请稍后再试', 'data' => null]);
        }

        $dramaId = (int) $request->post('drama_id', 0);
        if ($dramaId <= 0) {
            return json(['code' => 0, 'msg' => '参数错误', 'data' => null]);
        }
        if (!($drama = DramaShard::find($dramaId)) || (int) $drama['status'] !== 1) {
            return json(['code' => 0, 'msg' => '短剧不存在或已下架', 'data' => null]);
        }

        $rowId = Db::name('favorite')->where('user_id', $uid)->where('drama_id', $dramaId)->value('id');
        if ($rowId) {
            Db::name('favorite')->where('id', $rowId)->delete();
            $active = false;
        } else {
            Db::name('favorite')->insert([
                'user_id'    => $uid,
                'drama_id'   => $dramaId,
                'created_at' => time(),
            ]);
            $active = true;
        }

        return json(['code' => 1, 'msg' => $active ? '已收藏' : '已取消收藏', 'data' => ['active' => $active]]);
    }
}
