<?php
declare(strict_types=1);

namespace app\model;

use think\Model;

class Goods extends Model
{
    protected $name = 'goods';

    public function orderDetails()
    {
        return $this->hasMany(OrderDetail::class, 'goods_id');
    }
}
