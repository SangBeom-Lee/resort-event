<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * 앱 전역 서비스 등록과 부팅 로직을 모으는 기본 Provider입니다.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * 서비스 컨테이너 바인딩이 필요할 때 여기에 등록합니다.
     *
     * @return void
     */
    public function register(): void
    {
        //
    }

    /**
     * 모든 서비스가 등록된 뒤 실행할 앱 초기화 로직을 둡니다.
     *
     * @return void
     */
    public function boot(): void
    {
        //
    }
}
