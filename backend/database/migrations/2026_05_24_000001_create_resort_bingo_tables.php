<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 리조트 빙고의 핵심 테이블을 처음 생성합니다.
 */
return new class extends Migration
{
    /**
     * 회원, 프로그램, 캡처, 출석 기록, 빙고 칸, 회원별 진행 테이블을 만듭니다.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('member_number')->unique();
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category')->default('general');
            $table->json('keywords')->nullable();
            $table->timestamps();
        });

        Schema::create('attendance_captures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->text('raw_text')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('analyzed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('capture_id')->nullable()->constrained('attendance_captures')->nullOnDelete();
            $table->decimal('confidence', 4, 2)->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bingo_cells', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('row');
            $table->unsignedTinyInteger('col');
            $table->string('label');
            $table->string('condition_type');
            $table->json('condition_config');
            $table->boolean('is_free')->default(false);
            $table->timestamps();

            $table->unique(['row', 'col']);
        });

        Schema::create('member_bingo_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bingo_cell_id')->constrained()->cascadeOnDelete();
            $table->timestamp('completed_at');
            $table->timestamps();

            $table->unique(['member_id', 'bingo_cell_id']);
        });
    }

    /**
     * 생성한 리조트 빙고 테이블을 의존성 역순으로 제거합니다.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('member_bingo_progress');
        Schema::dropIfExists('bingo_cells');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_captures');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('members');
    }
};
