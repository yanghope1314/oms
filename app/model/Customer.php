<?php
declare(strict_types=1);

namespace app\model;

use think\Model;

class Customer extends Model
{
    protected $name = 'customer';

    // One customer has many contacts
    public function contacts()
    {
        return $this->hasMany(CustomerContact::class, 'customer_id');
    }

    // One customer has many orders
    public function orders()
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    // Auto-compute full region
    public function getFullRegionAttr(): string
    {
        return ($this->province ?? '') . ($this->city ?? '') . ($this->district ?? '');
    }
}
