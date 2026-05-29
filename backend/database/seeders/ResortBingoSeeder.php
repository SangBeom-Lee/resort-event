<?php

namespace Database\Seeders;

use App\Models\BingoCell;
use App\Models\Member;
use App\Models\MemberBingoProgress;
use App\Models\Program;
use Illuminate\Database\Seeder;

class ResortBingoSeeder extends Seeder
{
    public function run(): void
    {
        $programs = [
            ['slug' => 'yoga', 'name' => '요가', 'category' => 'fitness', 'keywords' => ['요가', 'yoga']],
            ['slug' => 'pilates', 'name' => '필라테스', 'category' => 'fitness', 'keywords' => ['필라테스', 'pilates']],
            ['slug' => 'reformer', 'name' => '리포머', 'category' => 'fitness', 'keywords' => ['리포머', 'reformer']],
            ['slug' => 'barrel', 'name' => '배럴', 'category' => 'fitness', 'keywords' => ['배럴', 'barrel']],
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
            [1, 0, '배럴 3회', 'program_count', ['program_slug' => 'barrel', 'min_count' => 3]],
            [1, 1, 'OPEN', 'free', []],
            [1, 2, '총 10회', 'total_attendance', ['min_count' => 10]],
            [2, 0, '총 5회', 'total_attendance', ['min_count' => 5]],
            [2, 1, '리포머 1회', 'program_count', ['program_slug' => 'reformer', 'min_count' => 1]],
            [2, 2, '배럴 1회', 'program_count', ['program_slug' => 'barrel', 'min_count' => 1]],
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
