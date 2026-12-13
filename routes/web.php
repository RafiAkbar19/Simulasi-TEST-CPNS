<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\QuestionImportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::post('/exams', [ExamController::class, 'store'])->name('exams.store');
Route::get('/exams/{attempt}', [ExamController::class, 'show'])->name('exams.show');
Route::patch('/exams/{attempt}/answer', [ExamController::class, 'saveAnswer'])->name('exams.answer');
Route::post('/exams/{attempt}/submit', [ExamController::class, 'submit'])->name('exams.submit');
Route::get('/exams/{attempt}/review', [ExamController::class, 'review'])->name('exams.review');

Route::get('/questions/import', [QuestionImportController::class, 'index'])->name('questions.import.index');
Route::post('/questions/import', [QuestionImportController::class, 'store'])->name('questions.import.store');
