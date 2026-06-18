<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\model\Goods as GoodsModel;
use think\facade\View;

class Goods extends BaseController
{
    /** List goods with fuzzy search */
    public function index()
    {
        $this->requireRole(['admin', 'data_admin']);

        $keyword = input('get.keyword', '');
        $query = GoodsModel::where('status', 1);
        if (!empty($keyword)) {
            $query->where('name|category', 'like', "%{$keyword}%");
        }
        $list = $query->order('id', 'desc')->paginate(15);

        View::assign('list', $list);
        View::assign('keyword', $keyword);
        return View::fetch();
    }

    /** Add page */
    public function add()
    {
        $this->requireRole(['admin', 'data_admin']);
        return View::fetch();
    }

    /** Save new goods */
    public function save()
    {
        $this->requireRole(['admin', 'data_admin']);
        GoodsModel::create(input('post.'));
        $this->redirectWith('/goods', '货物添加成功', 'success');
    }

    /** Edit page */
    public function edit($id)
    {
        $this->requireRole(['admin', 'data_admin']);
        $row = GoodsModel::findOrEmpty($id);
        if ($row->isEmpty()) {
            $this->redirectWith('/goods', '货物不存在', 'error');
        }
        View::assign('row', $row);
        return View::fetch();
    }

    /** Update goods */
    public function update()
    {
        $this->requireRole(['admin', 'data_admin']);
        $id = input('post.id/d', 0);
        $goods = GoodsModel::findOrEmpty($id);
        if ($goods->isEmpty()) {
            $this->redirectWith('/goods', '货物不存在', 'error');
        }
        $goods->save(input('post.'));
        $this->redirectWith('/goods', '货物更新成功', 'success');
    }

    /** Delete goods (soft) */
    public function delete($id)
    {
        $this->requireRole(['admin', 'data_admin']);
        $goods = GoodsModel::findOrEmpty($id);
        if (!$goods->isEmpty()) {
            $goods->save(['status' => 0]);
        }
        $this->redirectWith('/goods', '货物已删除', 'success');
    }
}
