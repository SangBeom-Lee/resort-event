<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 출석 인정 대상 프로그램과 OCR 매칭용 키워드를 저장합니다.
 */
class Program extends Model
{
    protected $fillable = ['name', 'slug', 'category', 'keywords'];

    /**
     * OCR 매칭 키워드 목록을 배열로 변환합니다.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'keywords' => 'array',
        ];
    }

    /**
     * 이 프로그램으로 인정된 출석 기록들입니다.
     *
     * @return HasMany
     */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }
}
