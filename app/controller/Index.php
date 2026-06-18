<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\model\Customer;
use app\model\Goods;
use app\model\Order;
use app\model\User;
use think\facade\View;

class Index extends BaseController
{
    /** Dashboard — role-based overview */
    public function index()
    {
        $this->requireLogin();

        $role = $this->user['role'];
        $stats = [];

        // Common counts
        if (in_array($role, ['admin', 'data_admin'])) {
            $stats['customer_count'] = Customer::where('status', 1)->count();
            $stats['goods_count']     = Goods::where('status', 1)->count();
        }

        if (in_array($role, ['admin', 'cs'])) {
            $stats['order_draft']     = Order::where('status', 'draft')->count();
            $stats['order_submitted'] = Order::where('status', 'submitted')->count();
            $stats['order_total']     = Order::count();
        }

        if (in_array($role, ['admin', 'reviewer'])) {
            $stats['pending_review'] = Order::where('status', 'submitted')->count();
            $stats['reviewed_today'] = Order::where('status', '<>', 'submitted')
                ->where('status', '<>', 'draft')
                ->whereDay('review_time', date('Y-m-d'))->count();
        }

        if ($role === 'admin') {
            $stats['user_count'] = User::count();
        }

        // Recent orders
        $recentOrders = Order::with('customer')
            ->order('create_time', 'desc')
            ->limit(10)
            ->select();

        View::assign('stats', $stats);
        View::assign('recentOrders', $recentOrders);
        View::assign('role', $role);
        return View::fetch();
    }
}
