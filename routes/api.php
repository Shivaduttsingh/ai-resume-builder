<?php

use App\Http\Controllers\AIController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AI API Routes
|--------------------------------------------------------------------------
|
| These routes handle AI-powered text enhancement.
| All routes are protected by the 'auth:sanctum' middleware.
|
*/

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/ai/enhance-text', [AIController::class, 'enhanceText'])
        ->name('api.ai.enhance-text');
});
