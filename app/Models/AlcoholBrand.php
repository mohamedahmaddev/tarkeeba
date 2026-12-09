<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlcoholBrand extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_seeded' => 'boolean',
            'position' => 'integer',
        ];
    }
}
