<?php
declare(strict_types=1);

namespace app\model;

use think\Model;

class CustomerContact extends Model
{
    protected $name = 'customer_contact';
    public $timestamps = false;

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
