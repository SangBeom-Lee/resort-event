<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BingoController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('member.auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/bingo', [BingoController::class, 'index'])->name('bingo.index');
    Route::post('/bingo/upload', [BingoController::class, 'upload'])->name('bingo.upload');
});
