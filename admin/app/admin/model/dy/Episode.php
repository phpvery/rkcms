<?php

namespace app\admin\model\dy;

use think\Model;

/**
 * 短剧分集模型（表 dj_episode）
 */
class Episode extends Model
{
    protected $table = 'dj_episode';

    protected $autoWriteTimestamp = false;
}
