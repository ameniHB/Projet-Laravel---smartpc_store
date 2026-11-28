<?php

namespace App\Models;
use App\Models\Brand;
use Illuminate\Database\Eloquent\Model;
use App\Models\ProductSpecification;
use App\Models\ProductImage;
class Product extends Model
{
    //
    protected $fillable=['name','description','image','price','stock','category_id'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
    public function orders()
    {
        return $this->belongsToMany(Order::class)->withPivot('quantity');
    }
    public function brand()
{
    return $this->belongsTo(Brand::class);
}
public function specifications()
{
    return $this->hasMany(ProductSpecification::class);
}
public function images()
{
    return $this->hasMany(ProductImage::class);
}
}
