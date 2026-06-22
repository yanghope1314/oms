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

    /** Register page (GET) or process registration (POST) */
    public function register()
    {
        // Already logged in → redirect to dashboard
        if ($this->user) {
            $this->redirectWith('/dashboard', '', 'success');
        }

        // POST request → process registration
        if (request()->isPost()) {
            $username   = input('post.username', '');
            $password   = input('post.password', '');
            $password2  = input('post.password2', '');
            $realName   = input('post.real_name', '');
            $phone      = input('post.phone', '');
            $email      = input('post.email', '');

            // Validate
            if (empty($username) || empty($password) || empty($realName)) {
                $this->redirectWith('/register', '请填写账号、密码和真实姓名', 'error');
            }
            if (strlen($password) < 6) {
                $this->redirectWith('/register', '密码至少6位', 'error');
            }
            if ($password !== $password2) {
                $this->redirectWith('/register', '两次密码不一致', 'error');
            }
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
                $this->redirectWith('/register', '账号只能包含英文字母、数字和下划线', 'error');
            }

            // Check if username already exists
            $exists = User::where('username', $username)->find();
            if ($exists) {
                $this->redirectWith('/register', '该账号已被注册，请更换', 'error');
            }

            // Create user (default role: cs, status: enabled)
            User::create([
                'username'  => $username,
                'password'  => User::encryptPassword($password),
                'real_name' => $realName,
                'role'      => 'cs',
                'phone'     => $phone ?: null,
                'email'     => $email ?: null,
                'status'    => 1,
            ]);

            // Auto-login after registration
            $user = User::where('username', $username)->find();
            Session::set('user', $user->toArray());
            $this->redirectWith('/dashboard', '注册成功，欢迎加入！', 'success');
        }

        // GET request → show register form
        return View::fetch();
    }

    /** Logout */
    public function logout()
    {
        Session::clear();
        $this->redirectWith('/login', '已安全退出', 'success');
    }
}
