<?php
// Route definitions for OMS
use think\facade\Route;

// Index / Login / Register
Route::rule('/',            'Login/index',    'GET|POST');
Route::rule('/login',       'Login/index',    'GET|POST');
Route::rule('/register',    'Login/register', 'GET|POST');
Route::get('/logout',      'Login/logout');

// Dashboard
Route::get('/dashboard', 'Index/index');

// Customer management
Route::get('/customer',          'Customer/index');
Route::get('/customer/add',      'Customer/add');
Route::post('/customer/save',    'Customer/save');
Route::get('/customer/edit/<id>', 'Customer/edit');
Route::post('/customer/update',  'Customer/update');
Route::get('/customer/delete/<id>', 'Customer/delete');
Route::get('/customer/detail/<id>', 'Customer/detail');

// Goods management
Route::get('/goods',          'Goods/index');
Route::get('/goods/add',      'Goods/add');
Route::post('/goods/save',    'Goods/save');
Route::get('/goods/edit/<id>', 'Goods/edit');
Route::post('/goods/update',  'Goods/update');
Route::get('/goods/delete/<id>', 'Goods/delete');

// Order management
Route::get('/order',             'Order/index');
Route::get('/order/add',         'Order/add');
Route::post('/order/save',       'Order/save');
Route::get('/order/edit/<id>',    'Order/edit');
Route::post('/order/update',     'Order/update');
Route::get('/order/detail/<id>',  'Order/detail');
Route::get('/order/submit/<id>',  'Order/submit');
Route::get('/order/delete/<id>', 'Order/delete');
Route::get('/order/review/<id>',  'Order/review');
Route::post('/order/doReview',   'Order/doReview');

// User management (admin only)
Route::get('/user',          'User/index');
Route::get('/user/add',      'User/add');
Route::post('/user/save',    'User/save');
Route::get('/user/edit/<id>', 'User/edit');
Route::post('/user/update',  'User/update');
Route::get('/user/delete/<id>', 'User/delete');
