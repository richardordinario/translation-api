<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LocaleController;
use App\Http\Controllers\Api\TranslationController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'store']);

Route::middleware('auth.token')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy']);
    Route::get('/locales', [LocaleController::class, 'index']);
    Route::post('/locales', [LocaleController::class, 'store']);
    Route::get('/locales/{locale}', [LocaleController::class, 'show']);
    Route::match(['put', 'patch'], '/locales/{locale}', [LocaleController::class, 'update']);
    Route::delete('/locales/{locale}', [LocaleController::class, 'destroy']);
    Route::get('/translations/export', [TranslationController::class, 'export']);
    Route::get('/translations', [TranslationController::class, 'index']);
    Route::post('/translations', [TranslationController::class, 'store']);
    Route::get('/translations/{translation}', [TranslationController::class, 'show']);
    Route::match(['put', 'patch'], '/translations/{translation}', [TranslationController::class, 'update']);
});
