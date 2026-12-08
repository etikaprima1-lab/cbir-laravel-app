<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Image extends Model
{
    protected $fillable = [
        'name',
        'description',
        'image_path',
        'features',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
        ];
    }
}