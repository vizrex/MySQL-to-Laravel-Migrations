<?php

use App\Http\Controllers\MigrationController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Auth::routes();

Route::middleware('auth')->group(function () {
    Route::view('/home', 'home')->name('home');

    Route::post('/upload', [MigrationController::class, 'upload'])->name('dump.upload');
    Route::post('/process', [MigrationController::class, 'process'])->name('dump.process');
    Route::post('/generate', [MigrationController::class, 'generate'])->name('migrations.generate');
});
