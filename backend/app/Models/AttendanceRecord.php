<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * OCR 분석을 통과해 실제 출석으로 인정된 프로그램 기록입니다.
 */
class AttendanceRecord extends Model
{
    protected $fillable = [
        'member_id',
        'program_id',
        'capture_id',
        'session_date',
        'room_text',
        'confidence',
        'verified_at',
    ];

    /**
     * 출석 날짜, 신뢰도, 인증 시각의 타입 변환 규칙을 정의합니다.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'confidence' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * 이 출석 기록을 가진 회원입니다.
     *
     * @return BelongsTo
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * 출석으로 인정된 프로그램입니다.
     *
     * @return BelongsTo
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * 이 출석 기록을 만든 원본 캡처입니다.
     *
     * @return BelongsTo
     */
    public function capture(): BelongsTo
    {
        return $this->belongsTo(AttendanceCapture::class, 'capture_id');
    }
}
