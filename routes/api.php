<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ChildController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\ProgressController;
use App\Http\Controllers\Api\ParentZoneController;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
});

Route::middleware('auth:sanctum')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Child profiles
    Route::get('/children', [ChildController::class, 'index']);
    Route::post('/children', [ChildController::class, 'store']);
    Route::put('/children/{id}', [ChildController::class, 'update']);
    Route::get('/avatars', [ChildController::class, 'getAvatars']);

    // Shop
    Route::get('/shop', [ChildController::class, 'shop']);
    Route::post('/shop/buy/{id}', [ChildController::class, 'buyReward']);
    Route::post('/shop/equip/{id}', [ChildController::class, 'equipReward']);

    // Courses & Lessons
    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{slug}', [CourseController::class, 'show']);

    // Progress & Quiz
    Route::post('/add-stars', [ProgressController::class, 'addStars']);
    Route::get('/quiz/questions', [ProgressController::class, 'getQuizQuestions']);

    // Parent Zone Controls
    Route::prefix('parent-zone')->group(function () {
        Route::post('/verify', [ParentZoneController::class, 'verifyPin']);
        Route::post('/update-pin', [ParentZoneController::class, 'updatePin']);
        Route::post('/seed-coins', [ParentZoneController::class, 'seedCoins']);
        Route::post('/reset-progress', [ParentZoneController::class, 'resetProgress']);
        Route::get('/activities', [ParentZoneController::class, 'getActivitiesFeed']);
    });
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
