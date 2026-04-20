<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'address' => 'array',
            'is_read' => 'boolean',
            'payment' => 'boolean',
        ];
    }
}