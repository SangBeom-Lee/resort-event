<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 같은 프로그램을 여러 번 출석 인정할 수 있도록 기존 unique 제약을 제거합니다.
 */
return new class extends Migration
{
    private const UNIQUE_INDEX = 'attendance_records_member_id_program_id_unique';

    /**
     * member_id + program_id unique 인덱스가 있으면 제거합니다.
     *
     * @return void
     */
    public function up(): void
    {
        if (! Schema::hasTable('attendance_records')) {
            return;
        }

        if (! in_array(self::UNIQUE_INDEX, Schema::getIndexListing('attendance_records'), true)) {
            return;
        }

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropForeign(['member_id']);
            $table->dropForeign(['program_id']);
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropUnique(['member_id', 'program_id']);
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
            $table->foreign('program_id')->references('id')->on('programs')->cascadeOnDelete();
        });
    }

    /**
     * 롤백 시 회원별 프로그램 1회 제한 unique 인덱스를 복원합니다.
     *
     * @return void
     */
    public function down(): void
    {
        if (! Schema::hasTable('attendance_records')) {
            return;
        }

        if (in_array(self::UNIQUE_INDEX, Schema::getIndexListing('attendance_records'), true)) {
            return;
        }

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropForeign(['member_id']);
            $table->dropForeign(['program_id']);
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->unique(['member_id', 'program_id']);
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
            $table->foreign('program_id')->references('id')->on('programs')->cascadeOnDelete();
        });
    }
};
