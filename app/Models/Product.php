<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];
    protected $casts = [
        'colors' => 'array',
        'is_active' => 'boolean',
    ];
    public function collection()
    {
        return $this->belongsTo(Collection::class);
    }
}
