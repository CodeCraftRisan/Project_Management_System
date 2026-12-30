<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $fillable = ['sku', 'name', 'unit', 'reorder_at', 'cost_paisa'];

    public function scopeLow($query)
    {
        return $query->whereColumn('quantity', '<=', 'reorder_at');
    }
}
