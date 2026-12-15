<?php

use App\Http\Controllers\LessonController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('modules', [ModuleController::class, 'index'])->name('modules.index');
Route::get('modules/{module}', [ModuleController::class, 'show'])->name('modules.show');
Route::get('lessons/{lesson}', [LessonController::class, 'show'])->name('lessons.show');

Route::apiResource('questions', QuestionController::class);

Route::middleware('auth')->group(function (): void {
    Route::get('reviews/due', [ReviewController::class, 'due'])->name('reviews.due');
    Route::post('reviews/terms/{term}', [ReviewController::class, 'submit'])->name('reviews.submit');

    Route::get('progress', [ProgressController::class, 'show'])->name('progress.show');
    Route::post('lessons/{lesson}/complete', [ProgressController::class, 'completeLesson'])->name('lessons.complete');
    Route::patch('progress/daily-goal', [ProgressController::class, 'updateDailyGoal'])->name('progress.daily-goal.update');
    Route::post('progress/streak-freezes', [ProgressController::class, 'grantFreeze'])->name('progress.streak-freezes.grant');
});
