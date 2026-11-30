<?php

use App\Http\Controllers\Api\Careers\ApplicationController;
use App\Http\Controllers\Api\Careers\JobController;
use Illuminate\Support\Facades\Route;

Route::prefix('careers')->group(function () {
    Route::get('/jobs', [JobController::class, 'index']);
    Route::get('/jobs/{slug}', [JobController::class, 'show']);
    Route::post('/jobs/{slug}/applications', [ApplicationController::class, 'store'])
        ->middleware('throttle:5,1,careers');
});
