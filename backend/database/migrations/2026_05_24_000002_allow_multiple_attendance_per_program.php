<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const UNIQUE_INDEX = 'attendance_records_member_id_program_id_unique';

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
