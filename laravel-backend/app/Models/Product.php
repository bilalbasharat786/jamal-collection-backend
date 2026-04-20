<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
   // 1. Laravel ko ijazat dena ke frontend se aane wala sara data save kar lo
    protected $guarded = []; 

    // 2. Laravel ko batana ke yeh columns Database mein JSON hain, 
    // inko automatically React wale Arrays/Objects mein badal dena!
    protected $casts = [
        'sizes' => 'array',
        'images' => 'array',
        'colors' => 'array',
        'images_by_color' => 'array',
        'best_seller' => 'boolean',
    ];
}
