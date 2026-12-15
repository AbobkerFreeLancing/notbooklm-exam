<?php

use App\Http\Controllers\ProgressController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::apiResource('questions', QuestionController::class);

Route::middleware('auth')->group(function (): void {
    Route::get('reviews/due', [ReviewController::class, 'due'])->name('reviews.due');
    Route::post('reviews/{question}', [ReviewController::class, 'submit'])->name('reviews.submit');

    Route::get('progress', [ProgressController::class, 'show'])->name('progress.show');
    Route::post('progress/lessons/complete', [ProgressController::class, 'completeLesson'])->name('progress.lessons.complete');
    Route::patch('progress/daily-goal', [ProgressController::class, 'updateDailyGoal'])->name('progress.daily-goal.update');
    Route::post('progress/streak-freezes', [ProgressController::class, 'grantFreeze'])->name('progress.streak-freezes.grant');
});
