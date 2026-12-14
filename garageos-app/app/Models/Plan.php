<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'key',
        'name',
        'price',
        'currency',
        'max_users',
        'max_branches',
        'features',
        'sort_order',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'max_users' => 'integer',
            'max_branches' => 'integer',
            'features' => 'array',
            'sort_order' => 'integer',
            'active' => 'boolean',
        ];
    }
}
