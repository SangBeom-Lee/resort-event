<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    protected $fillable = ['name', 'member_number'];

    public function captures(): HasMany
    {
        return $this->hasMany(AttendanceCapture::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function bingoProgress(): HasMany
    {
        return $this->hasMany(MemberBingoProgress::class);
    }
}
