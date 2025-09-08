<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LanguageController;
use App\Http\Controllers\Api\TranslationController;
use App\Http\Controllers\Api\TranslationKeyController;
use App\Http\Controllers\Api\TranslationProjectController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Authentication routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public language routes (no authentication required)
Route::prefix('languages')->group(function () {
    Route::get('/', [LanguageController::class, 'index']);
    Route::get('/active', [LanguageController::class, 'active']);
    Route::get('/{language}', [LanguageController::class, 'show']);
});

// Protected translation management routes
Route::middleware('auth:sanctum')->group(function () {
    // Authentication routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    
    // Admin only routes
    Route::middleware('role:admin')->group(function () {
        // Language management
        Route::post('/languages', [LanguageController::class, 'store']);
        Route::put('/languages/{language}', [LanguageController::class, 'update']);
        Route::delete('/languages/{language}', [LanguageController::class, 'destroy']);
        
        // User management
        Route::get('/users', [AuthController::class, 'users']);
        Route::put('/users/{user}/role', [AuthController::class, 'updateUserRole']);
    });
    
    // Translation Projects
    Route::prefix('projects')->group(function () {
        Route::get('/', [TranslationProjectController::class, 'index']);
        Route::post('/', [TranslationProjectController::class, 'store']);
        Route::get('/{translationProject}', [TranslationProjectController::class, 'show']);
        Route::put('/{translationProject}', [TranslationProjectController::class, 'update']);
        Route::delete('/{translationProject}', [TranslationProjectController::class, 'destroy']);
        Route::get('/{translationProject}/statistics', [TranslationProjectController::class, 'statistics']);
        
        // Translation Keys within a project
        Route::prefix('{translationProject}/keys')->group(function () {
            Route::get('/', [TranslationKeyController::class, 'index']);
            Route::post('/', [TranslationKeyController::class, 'store']);
            Route::post('/bulk-import', [TranslationKeyController::class, 'bulkImport']);
            Route::get('/{key}', [TranslationKeyController::class, 'show']);
            Route::put('/{key}', [TranslationKeyController::class, 'update']);
            Route::delete('/{key}', [TranslationKeyController::class, 'destroy']);
            
            // Translations for a specific key
            Route::prefix('{key}/translations')->group(function () {
                Route::get('/', [TranslationController::class, 'index']);
                Route::post('/', [TranslationController::class, 'store']);
                Route::get('/{translation}', [TranslationController::class, 'show']);
                Route::put('/{translation}', [TranslationController::class, 'update']);
                Route::delete('/{translation}', [TranslationController::class, 'destroy']);
                Route::post('/{translation}/approve', [TranslationController::class, 'approve']);
                Route::post('/{translation}/reject', [TranslationController::class, 'reject']);
            });
        });
        
        // Get all translations for a specific language in a project
        Route::get('/{translationProject}/translations/language/{language}', [TranslationController::class, 'byLanguage']);
    });
});