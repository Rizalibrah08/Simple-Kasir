<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $fillable = ['invoice_number', 'total_price', 'pay_amount', 'change_amount'];

    public function saleDetails()
    {
        return $this->hasMany(SaleDetail::class);
    }
}
