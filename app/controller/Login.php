<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\model\User;
use think\facade\Session;
use think\facade\View;

class Login extends BaseController
{
    /** Show login page (GET) or process login (POST) */
    public function index()
    {
        // Already logged in → redirect to dashboard
        if ($this->user) {
            $this->redirectWith('/dashboard', '', 'success');
        }

        // POST request → process login
        if (request()->isPost()) {
            $username = input('post.username', '');
            $password = input('post.password', '');

            if (empty($username) || empty($password)) {
                $this->redirectWith('/login', '账号和密码不能为空', 'error');
            }

            $user = User::where('username', $username)->find();
            if (!$user || !$user->verifyPassword($password)) {
                $this->redirectWith('/login', '账号或密码错误', 'error');
            }

            if ($user['status'] != 1) {
                $this->redirectWith('/login', '账号已被禁用，请联系管理员', 'error');
            }

            Session::set('user', $user->toArray());
            $this->redirectWith('/dashboard', '欢迎回来，' . $user['real_name'] . '！', 'success');
        }

        // GET request → show login form
        return View::fetch();
    }

    /** Logout */
    public function logout()
    {
        Session::clear();
        $this->redirectWith('/login', '已安全退出', 'success');
    }
}
