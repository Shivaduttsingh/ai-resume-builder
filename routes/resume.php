<?php

use App\Http\Controllers\ResumeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Resume Routes
|--------------------------------------------------------------------------
|
| These routes handle all Resume CRUD operations.
| All routes are protected by the 'auth' and 'verified' middleware.
|
*/

Route::middleware(['auth', 'verified'])->group(function () {

    Route::resource('resumes', ResumeController::class);

    Route::get('resumes/{resume}/download-pdf', [ResumeController::class, 'downloadPdf'])
        ->name('resumes.download-pdf');
});
