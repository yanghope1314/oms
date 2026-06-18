<?php
declare(strict_types=1);

namespace app;

use think\App;
use think\facade\Cookie;
use think\facade\Session;
use think\facade\View;

/**
 * Base controller — shared auth & view helpers
 */
abstract class BaseController
{
    protected $app;
    protected $user = null;

    public function __construct(App $app)
    {
        $this->app  = $app;
        $this->user = Session::get('user');
        // Pass current user and base URL to all views
        View::assign('currentUser', $this->user);
        View::assign('appName', 'OMS 订单管理系统');
        // Compute base URL: domain + script dir (e.g. http://localhost/oms/public)
        $scriptName = $app->request->server('SCRIPT_NAME', '');
        $baseUrl = rtrim(dirname($scriptName), '/\\');
        View::assign('baseUrl', $baseUrl);
    }

    /** Require login; redirect if not authenticated */
    protected function requireLogin()
    {
        if (!$this->user) {
            $root = $this->app->request->root(true);
            $url  = rtrim($root, '/') . '/login';
            header('Location: ' . $url);
            exit;
        }
    }

    /** Require one of the specified roles */
    protected function requireRole(array $roles)
    {
        $this->requireLogin();
        if (!in_array($this->user['role'], $roles)) {
            die('<h2 style="color:red;text-align:center;margin-top:50px;">403 Forbidden — 您没有权限访问此功能</h2>');
        }
    }

    /** Check if current user has one of the roles */
    protected function hasRole(array $roles): bool
    {
        return $this->user && in_array($this->user['role'], $roles);
    }

    /** JSON success response */
    protected function success($msg = '操作成功', $data = null, int $code = 0)
    {
        return json(['code' => $code, 'msg' => $msg, 'data' => $data]);
    }

    /** JSON error response */
    protected function error($msg = '操作失败', int $code = 1)
    {
        return json(['code' => $code, 'msg' => $msg]);
    }

    /** Redirect with flash message */
    protected function redirectWith($url, $msg, $type = 'info')
    {
        if (!empty($msg)) {
            Session::set('flash_msg', $msg);
            Session::set('flash_type', $type);
        }
        // Save session & set cookie manually (since exit skips middleware)
        Session::save();
        $sessionConfig = $this->app->config->get('session');
        $cookieName = $sessionConfig['name'] ?? 'PHPSESSID';
        Cookie::set($cookieName, Session::getId(), $sessionConfig['expire'] ?? 1440);
        // Use root URL to handle subdirectory installations
        $root = $this->app->request->root(true);
        $url = rtrim($root, '/') . '/' . ltrim($url, '/');
        redirect($url)->send();
        exit;
    }
}
