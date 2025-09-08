<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TranslationProjectController;
use App\Http\Controllers\LanguageController;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Translation Management Routes
    Route::resource('translation-projects', TranslationProjectController::class);
    
    // Alternative routes for different URL formats
    Route::get('translationprojects', [TranslationProjectController::class, 'index'])->name('translationprojects.index');
    Route::get('translationprojects/{project}', [TranslationProjectController::class, 'show'])->name('translationprojects.show');
    
    // Language Management Routes
    Route::resource('languages', LanguageController::class);
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
