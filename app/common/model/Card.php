<?php
declare(strict_types=1);

namespace app\common\model;

use think\Model;

class Card extends Model
{
    protected $name = 'card';

    protected $autoWriteTimestamp = 'int';
    protected $createTime = 'created_at';
    protected $updateTime = false;
}
