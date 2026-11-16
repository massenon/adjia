<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    protected $fillable=[
      'en_Category_Name','en_Category_Slug','Status','en_Description','Category_Icon','Category_Image','fr_Category_Name','fr_Category_Slug','fr_Description'
    ];
    public function products()
    {
        return $this->hasMany(Product::class,'Category_Id');
    }

    public function getRouteKeyName()
    {
        return 'en_Category_Slug';
    }
}
