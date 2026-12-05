<?php

namespace Database\Seeders;

use App\Models\BingoCell;
use App\Models\Member;
use App\Models\MemberBingoProgress;
use App\Models\Program;
use Illuminate\Database\Seeder;

/**
 * 데모 회원, 프로그램 목록, 3x3 빙고판 조건을 초기화합니다.
 */
class ResortBingoSeeder extends Seeder
{
    /**
     * 프로그램/회원 데이터를 갱신하고 빙고 칸 정의를 다시 생성합니다.
     *
     * @return void
     */
    public function run(): void
    {
        $programs = [
            ['slug' => 'yoga', 'name' => '요가', 'category' => 'fitness', 'keywords' => ['요가룸', '요가']],
            ['slug' => 'pilates', 'name' => '필라테스', 'category' => 'fitness', 'keywords' => ['필라테스룸', '매트룸']],
            ['slug' => 'reformer', 'name' => '리포머', 'category' => 'fitness', 'keywords' => ['콤비리포머', '리포머룸']],
            ['slug' => 'barrel', 'name' => '바렐', 'category' => 'fitness', 'keywords' => ['바렐룸', '바렐']],
            ['slug' => 'chair', 'name' => '체어', 'category' => 'fitness', 'keywords' => ['체어룸', '체어']],
        ];

        foreach ($programs as $program) {
            Program::query()->updateOrCreate(
                ['slug' => $program['slug']],
                [
                    'name' => $program['name'],
                    'category' => $program['category'],
                    'keywords' => $program['keywords'],
                ],
            );
        }

        Member::query()->updateOrCreate(
            ['member_number' => '1001'],
            ['name' => '김리조트'],
        );
        Member::query()->updateOrCreate(
            ['member_number' => '1002'],
            ['name' => '이바다'],
        );

        MemberBingoProgress::query()->delete();
        BingoCell::query()->delete();

        $cells = [
            [0, 0, '요가 5회', 'program_count', ['program_slug' => 'yoga', 'min_count' => 5]],
            [0, 1, '필라테스 5회', 'program_count', ['program_slug' => 'pilates', 'min_count' => 5]],
            [0, 2, '리포머 3회', 'program_count', ['program_slug' => 'reformer', 'min_count' => 3]],
            [1, 0, '바렐 3회', 'program_count', ['program_slug' => 'barrel', 'min_count' => 3]],
            [1, 1, 'OPEN', 'free', []],
            [1, 2, '총 10회', 'total_attendance', ['min_count' => 10]],
            [2, 0, '총 5회', 'total_attendance', ['min_count' => 5]],
            [2, 1, '체어 3회', 'program_count', ['program_slug' => 'chair', 'min_count' => 3]],
            [2, 2, '리포머 1회', 'program_count', ['program_slug' => 'reformer', 'min_count' => 1]],
        ];

        foreach ($cells as [$row, $col, $label, $type, $config]) {
            BingoCell::query()->create([
                'row' => $row,
                'col' => $col,
                'label' => $label,
                'condition_type' => $type,
                'condition_config' => $config,
                'is_free' => $type === 'free',
            ]);
        }
    }
}
