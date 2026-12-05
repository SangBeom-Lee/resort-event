<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

// Laravel 기본 예시 콘솔 명령입니다. 현재 리조트 빙고 흐름에서는 사용하지 않습니다.
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
