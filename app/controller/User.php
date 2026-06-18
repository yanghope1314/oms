<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\model\User as UserModel;
use think\facade\View;

class User extends BaseController
{
    /** List all users — admin only */
    public function index()
    {
        $this->requireRole(['admin']);

        $keyword = input('get.keyword', '');
        $query = UserModel::where('id', '>', 0);
        if (!empty($keyword)) {
            $query->where('username|real_name', 'like', "%{$keyword}%");
        }
        $list = $query->order('id')->paginate(15);

        View::assign('list', $list);
        View::assign('keyword', $keyword);
        return View::fetch();
    }

    /** Add user page */
    public function add()
    {
        $this->requireRole(['admin']);
        return View::fetch();
    }

    /** Save new user */
    public function save()
    {
        $this->requireRole(['admin']);
        $data = input('post.');
        $data['password'] = UserModel::encryptPassword($data['password']);
        UserModel::create($data);
        $this->redirectWith('/user', '用户添加成功', 'success');
    }

    /** Edit user page */
    public function edit($id)
    {
        $this->requireRole(['admin']);
        $row = UserModel::findOrEmpty($id);
        if ($row->isEmpty()) {
            $this->redirectWith('/user', '用户不存在', 'error');
        }
        View::assign('row', $row);
        return View::fetch();
    }

    /** Update user */
    public function update()
    {
        $this->requireRole(['admin']);
        $id = input('post.id/d', 0);
        $user = UserModel::findOrEmpty($id);
        if ($user->isEmpty()) {
            $this->redirectWith('/user', '用户不存在', 'error');
        }
        $data = input('post.');
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = UserModel::encryptPassword($data['password']);
        }
        $user->save($data);
        $this->redirectWith('/user', '用户更新成功', 'success');
    }

    /** Delete user (cannot delete self) */
    public function delete($id)
    {
        $this->requireRole(['admin']);
        if ($id == $this->user['id']) {
            $this->redirectWith('/user', '不能删除自己', 'error');
        }
        $user = UserModel::findOrEmpty($id);
        if (!$user->isEmpty()) {
            $user->delete();
        }
        $this->redirectWith('/user', '用户已删除', 'success');
    }
}
