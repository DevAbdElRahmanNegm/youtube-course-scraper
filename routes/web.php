<?php

use App\Http\Controllers\Web\CourseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Course discovery
|--------------------------------------------------------------------------
|
| Main form (GET) and playlist discovery pipeline (POST).
|
*/

Route::get('/', [CourseController::class, 'index'])->name('courses.index');
Route::post('/courses', [CourseController::class, 'store'])->name('courses.fetch');
