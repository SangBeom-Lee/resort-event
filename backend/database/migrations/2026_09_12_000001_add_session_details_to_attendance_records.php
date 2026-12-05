<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 출석 기록에 수업 날짜/장소를 저장하고 같은 날짜 중복 인정을 막습니다.
 */
return new class extends Migration
{
    /**
     * 출석 날짜와 장소 텍스트를 추가하고 회원+프로그램+날짜 unique 제약을 겁니다.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->date('session_date')->nullable();
            $table->string('room_text')->nullable();

            $table->unique(
                ['member_id', 'program_id', 'session_date'],
                'attendance_records_member_program_date_unique',
            );
        });
    }

    /**
     * 출석 날짜/장소 컬럼과 중복 방지 인덱스를 제거합니다.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropUnique('attendance_records_member_program_date_unique');
            $table->dropColumn(['session_date', 'room_text']);
        });
    }
};
