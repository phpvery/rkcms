<?php
declare(strict_types=1);

namespace app\common\model;

use think\Model;

class Drama extends Model
{
    protected $name = 'drama';

    protected $autoWriteTimestamp = 'int';
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    public function episodes()
    {
        return $this->hasMany(Episode::class, 'drama_id')->order('ep_no', 'asc');
    }

    public function scopeOnline($query): void
    {
        $query->where('status', 1);
    }

    /** 列表只取必要字段，别把 intro 一起查出来 */
    public function scopeCard($query): void
    {
        $query->field('id,category_id,title,subtitle,cover,total_ep,is_vip,free_ep,views');
    }

    public function getCoverUrlAttr($value, array $data): string
    {
        return cover_url((string) ($data['cover'] ?? ''));
    }
}
