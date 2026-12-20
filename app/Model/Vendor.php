<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    public function vouchers()
    {
        return $this->hasMany(Voucher::class, 'vendor_id', 'id');
    }
}
