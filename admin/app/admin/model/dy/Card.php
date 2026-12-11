<?php

namespace app\admin\model\dy;

use think\Model;

/**
 * 卡密模型（表 dj_card）
 */
class Card extends Model
{
    protected $table = 'dj_card';

    protected $createTime = 'created_at';
    protected $updateTime = false;
    protected $autoWriteTimestamp = 'int';
}
