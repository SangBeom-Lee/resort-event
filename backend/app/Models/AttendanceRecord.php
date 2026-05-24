<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    protected $fillable = [
        'member_id',
        'program_id',
        'capture_id',
        'confidence',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function capture(): BelongsTo
    {
        return $this->belongsTo(AttendanceCapture::class, 'capture_id');
    }
}
