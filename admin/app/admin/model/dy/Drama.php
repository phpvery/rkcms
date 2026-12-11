<?php

namespace app\admin\model\dy;

use think\Model;

/**
 * 短剧模型（表 dj_drama）
 */
class Drama extends Model
{
    protected $table = 'dj_drama_1';

    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';
    protected $autoWriteTimestamp = 'int';
}
