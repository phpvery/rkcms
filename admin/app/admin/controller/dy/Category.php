<?php

namespace app\admin\controller\dy;

use app\admin\model\dy\Category as CategoryModel;
use app\common\controller\Backend;

/**
 * 短剧分类管理
 */
class Category extends Backend
{
    /**
     * @var object
     * @phpstan-var CategoryModel
     */
    protected object $model;

    protected string|array $quickSearchField = 'name';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new CategoryModel();
    }

    /**
     * 远程下拉数据
     */
    public function select(): void
    {
        $list = $this->model->field('id,name')->order('sort', 'desc')->order('id', 'asc')->select();
        $this->success('', ['list' => $list]);
    }
}
