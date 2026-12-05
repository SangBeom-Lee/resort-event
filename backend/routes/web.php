<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BingoController;
use Illuminate\Support\Facades\Route;

// 첫 접속은 로그인 화면으로 보냅니다.
Route::get('/', fn () => redirect()->route('login'));

// 로그인하지 않은 사용자가 접근하는 인증 화면입니다.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// member_id 세션이 있는 사용자만 빙고 화면과 업로드 기능을 사용할 수 있습니다.
Route::middleware('member.auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/bingo', [BingoController::class, 'index'])->name('bingo.index');
    Route::post('/bingo/upload', [BingoController::class, 'upload'])->name('bingo.upload');
});
