<?php
declare(strict_types=1);

namespace app\model;

use think\Model;

class Order extends Model
{
    protected $name = 'order';

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function details()
    {
        return $this->hasMany(OrderDetail::class, 'order_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /** Generate next order number */
    public static function generateOrderNo(): string
    {
        $prefix = 'OMS' . date('Ymd');
        $last = self::where('order_no', 'like', $prefix . '%')
            ->order('id', 'desc')->find();
        if ($last) {
            $seq = (int)substr($last['order_no'], -4) + 1;
        } else {
            $seq = 1;
        }
        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
    }
}
