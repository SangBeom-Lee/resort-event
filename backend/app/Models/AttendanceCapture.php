<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceCapture extends Model
{
    protected $fillable = [
        'member_id',
        'image_path',
        'raw_text',
        'status',
        'analyzed_at',
    ];

    protected function casts(): array
    {
        return [
            'analyzed_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'capture_id');
    }
}
