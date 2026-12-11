<?php
declare(strict_types=1);

namespace app\common\model;

use think\Model;

class Episode extends Model
{
    protected $name = 'episode';

    // 剧集不需要软时间戳，创建即固定
    protected $autoWriteTimestamp = false;

    public function drama()
    {
        return $this->belongsTo(Drama::class, 'drama_id');
    }
}
