<?php

use App\Http\Controllers\ResumeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return inertia('Welcome');
});

Route::get('/dashboard', [ResumeController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// ─── Resume Routes ───────────────────────────
require __DIR__ . '/resume.php';

// ─── Auth Routes (Laravel Breeze) ────────────
require __DIR__ . '/auth.php';
