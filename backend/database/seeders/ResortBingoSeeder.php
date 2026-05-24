<?php

namespace Database\Seeders;

use App\Models\BingoCell;
use App\Models\Member;
use App\Models\Program;
use Illuminate\Database\Seeder;

class ResortBingoSeeder extends Seeder
{
    public function run(): void
    {
        $programs = [
            ['slug' => 'morning-yoga', 'name' => '모닝 요가', 'category' => 'wellness', 'keywords' => ['요가', '모닝', 'yoga']],
            ['slug' => 'water-aerobics', 'name' => '워터 에어로빅', 'category' => 'activity', 'keywords' => ['워터', '에어로빅', '수영']],
            ['slug' => 'cooking-class', 'name' => '쿠킹 클래스', 'category' => 'food', 'keywords' => ['쿠킹', '요리', 'cooking']],
            ['slug' => 'wine-tasting', 'name' => '와인 테이스팅', 'category' => 'food', 'keywords' => ['와인', 'wine']],
            ['slug' => 'live-show', 'name' => '라이브 공연', 'category' => 'entertainment', 'keywords' => ['라이브', '공연', 'live']],
            ['slug' => 'beach-running', 'name' => '해변 러닝', 'category' => 'activity', 'keywords' => ['해변', '러닝', 'running']],
            ['slug' => 'meditation-workshop', 'name' => '명상 워크숍', 'category' => 'wellness', 'keywords' => ['명상', 'meditation']],
            ['slug' => 'kids-playground', 'name' => '키즈 놀이터', 'category' => 'family', 'keywords' => ['키즈', '어린이', 'kids']],
            ['slug' => 'sunset-party', 'name' => '선셋 파티', 'category' => 'entertainment', 'keywords' => ['선셋', '파티', 'sunset']],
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

        $cells = [
            [0, 0, '모닝 요가 참석', 'program', ['program_slug' => 'morning-yoga']],
            [0, 1, '음식 프로그램 1개', 'category', ['category' => 'food', 'min_count' => 1]],
            [0, 2, '웰니스 2개', 'category_count', ['category' => 'wellness', 'min_count' => 2]],
            [0, 3, '액티비티 1개', 'category', ['category' => 'activity']],
            [0, 4, '프로그램 3개', 'total_count', ['min_count' => 3]],

            [1, 0, '워터 에어로빅', 'program', ['program_slug' => 'water-aerobics']],
            [1, 1, 'FREE', 'free', []],
            [1, 2, '쿠킹 클래스', 'program', ['program_slug' => 'cooking-class']],
            [1, 3, '가족 프로그램', 'category', ['category' => 'family']],
            [1, 4, '엔터 1개', 'category', ['category' => 'entertainment']],

            [2, 0, '해변 러닝', 'program', ['program_slug' => 'beach-running']],
            [2, 1, '와인 테이스팅', 'program', ['program_slug' => 'wine-tasting']],
            [2, 2, '명상 워크숍', 'program', ['program_slug' => 'meditation-workshop']],
            [2, 3, '프로그램 5개', 'total_count', ['min_count' => 5]],
            [2, 4, '선셋 파티', 'program', ['program_slug' => 'sunset-party']],

            [3, 0, '라이브 공연', 'program', ['program_slug' => 'live-show']],
            [3, 1, '키즈 놀이터', 'program', ['program_slug' => 'kids-playground']],
            [3, 2, '서로 다른 4종', 'total_count', ['min_count' => 4]],
            [3, 3, '웰니스 1개', 'category', ['category' => 'wellness']],
            [3, 4, '음식 2개', 'category_count', ['category' => 'food', 'min_count' => 2]],

            [4, 0, '액티비티 2개', 'category_count', ['category' => 'activity', 'min_count' => 2]],
            [4, 1, '엔터 2개', 'category_count', ['category' => 'entertainment', 'min_count' => 2]],
            [4, 2, '프로그램 7개', 'total_count', ['min_count' => 7]],
            [4, 3, '가족+웰니스', 'combo', ['categories' => ['family', 'wellness']]],
            [4, 4, '올인원', 'total_count', ['min_count' => 9]],
        ];

        foreach ($cells as [$row, $col, $label, $type, $config]) {
            BingoCell::query()->updateOrCreate(
                ['row' => $row, 'col' => $col],
                [
                    'label' => $label,
                    'condition_type' => $type,
                    'condition_config' => $config,
                    'is_free' => $type === 'free',
                ],
            );
        }
    }
}
