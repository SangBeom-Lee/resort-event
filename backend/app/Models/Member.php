<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 이벤트 참여 회원입니다. 이름과 회원번호로 로그인합니다.
 */
class Member extends Model
{
    protected $fillable = ['name', 'member_number'];

    /**
     * 회원이 업로드한 모든 캡처입니다.
     *
     * @return HasMany
     */
    public function captures(): HasMany
    {
        return $this->hasMany(AttendanceCapture::class);
    }

    /**
     * 회원에게 인정된 모든 출석 기록입니다.
     *
     * @return HasMany
     */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /**
     * 회원별로 완료된 빙고 칸 목록입니다.
     *
     * @return HasMany
     */
    public function bingoProgress(): HasMany
    {
        return $this->hasMany(MemberBingoProgress::class);
    }
}
