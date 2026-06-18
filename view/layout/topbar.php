<?php
use think\facade\Session;
$user = Session::get('user');
$controller = request()->controller();
$titles = [
    'Index'    => '系统仪表盘',
    'Customer' => '客户管理',
    'Goods'    => '货物管理',
    'Order'    => '订单管理',
    'User'     => '用户管理',
];
$title = $titles[$controller] ?? '';
// Compute base URL reliably
$base = isset($baseUrl) ? $baseUrl : rtrim(dirname(request()->root(true)), '/');
?>
<div class="topbar">
    <div>
        <div class="topbar-title"><?= $title ?></div>
        <div class="topbar-breadcrumb">
            <a href="<?= $base ?>/dashboard">首页</a> / <?= $title ?>
        </div>
    </div>
    <div class="topbar-actions">
        <span style="font-size:13px;color:#64748B;"><?= htmlspecialchars($user['real_name'] ?? '') ?></span>
        <a href="<?= $base ?>/logout" class="btn-logout" onclick="return confirm('确定退出登录？')">退出</a>
    </div>
</div>
