<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberBingoProgress extends Model
{
    protected $table = 'member_bingo_progress';

    protected $fillable = [
        'member_id',
        'bingo_cell_id',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function cell(): BelongsTo
    {
        return $this->belongsTo(BingoCell::class, 'bingo_cell_id');
    }
}
