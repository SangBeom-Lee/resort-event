<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 사용자가 업로드한 캡처 이미지와 OCR 원문/분석 상태를 저장합니다.
 */
class AttendanceCapture extends Model
{
    protected $fillable = [
        'member_id',
        'image_path',
        'raw_text',
        'status',
        'analyzed_at',
    ];

    /**
     * analyzed_at 값을 날짜/시간 객체로 변환합니다.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'analyzed_at' => 'datetime',
        ];
    }

    /**
     * 이 캡처를 업로드한 회원입니다.
     *
     * @return BelongsTo
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * 이 캡처에서 인정된 출석 기록들입니다.
     *
     * @return HasMany
     */
    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'capture_id');
    }
}
