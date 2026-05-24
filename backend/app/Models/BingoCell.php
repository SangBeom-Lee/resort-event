<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BingoCell extends Model
{
    protected $fillable = [
        'row',
        'col',
        'label',
        'condition_type',
        'condition_config',
        'is_free',
    ];

    protected function casts(): array
    {
        return [
            'condition_config' => 'array',
            'is_free' => 'boolean',
        ];
    }
}
