<?php

use App\Http\Controllers\AuthController;
use App\Livewire\Glossary;
use App\Livewire\LearningPath;
use App\Livewire\LectureImport;
use App\Livewire\LessonPlayer;
use App\Livewire\Profile;
use App\Livewire\SmartReview;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('learn')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/learn', LearningPath::class)->name('learn');
    Route::get('/glossary', Glossary::class)->name('glossary');
    Route::get('/lesson/{lesson}', LessonPlayer::class)->name('lesson.play');
    Route::get('/review', SmartReview::class)->name('review');
    Route::get('/profile', Profile::class)->name('profile');
    Route::get('/admin/lectures/import', LectureImport::class)->name('admin.lectures.import');
});
