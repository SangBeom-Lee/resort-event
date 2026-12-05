<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * 리조트 빙고에 필요한 초기 데이터를 등록합니다.
     *
     * @return void
     */
    public function run(): void
    {
        $this->call(ResortBingoSeeder::class);
    }
}
