<?php
declare(strict_types=1);

namespace app\model;

use think\Model;

class OrderDetail extends Model
{
    protected $name = 'order_detail';
    protected $autoWriteTimestamp = false;

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function goods()
    {
        return $this->belongsTo(Goods::class, 'goods_id');
    }
}
