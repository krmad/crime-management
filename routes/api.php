<?php

use App\Http\Controllers\Api\V1\GunshotIngestionController;
use App\Http\Middleware\AuthenticateGunshotSensor;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/gunshots', GunshotIngestionController::class)
        ->middleware([AuthenticateGunshotSensor::class, 'throttle:gunshot-ingest'])
        ->name('api.v1.gunshots.store');
});
