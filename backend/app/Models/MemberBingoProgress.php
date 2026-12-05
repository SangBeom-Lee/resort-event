<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 회원이 완료한 빙고 칸과 완료 시각을 저장합니다.
 */
class MemberBingoProgress extends Model
{
    protected $table = 'member_bingo_progress';

    protected $fillable = [
        'member_id',
        'bingo_cell_id',
        'completed_at',
    ];

    /**
     * completed_at 값을 날짜/시간 객체로 변환합니다.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    /**
     * 이 빙고 진행 기록의 회원입니다.
     *
     * @return BelongsTo
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * 완료된 빙고 칸입니다.
     *
     * @return BelongsTo
     */
    public function cell(): BelongsTo
    {
        return $this->belongsTo(BingoCell::class, 'bingo_cell_id');
    }
}
