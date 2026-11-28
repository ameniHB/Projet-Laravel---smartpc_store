<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    //
    protected $fillable=['num','date'];
    function products()
    {
        return $this->belongsToMany(Product::class)->withPivot('quantity');
    }
}
