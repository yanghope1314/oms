<?php
// Common helper functions

if (!function_exists('encryptPassword')) {
    function encryptPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT);
    }
}

if (!function_exists('roleLabel')) {
    function roleLabel(string $role): string {
        return match($role) {
            'admin'      => '系统管理员',
            'data_admin' => '基础数据管理员',
            'cs'         => '客服',
            'reviewer'   => '审核员',
            default      => $role,
        };
    }
}

if (!function_exists('statusLabel')) {
    function statusLabel(string $status): string {
        return match($status) {
            'draft'     => '草稿',
            'submitted' => '待审核',
            'approved'  => '审核通过',
            'rejected'  => '审核不通过',
            default     => $status,
        };
    }
}

if (!function_exists('view_path')) {
    function view_path(): string {
        return app()->getRootPath() . 'view' . DIRECTORY_SEPARATOR;
    }
}
