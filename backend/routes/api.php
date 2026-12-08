<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\SiteHistoryController;
use App\Http\Controllers\Api\SummaryController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('summary', SummaryController::class);

    Route::apiResource('sites', SiteController::class);
    Route::post('sites/{site}/check', [SiteController::class, 'checkNow'])->middleware('throttle:manual-check');
    Route::get('sites/{site}/checks', [SiteHistoryController::class, 'checks']);
    Route::get('sites/{site}/incidents', [SiteHistoryController::class, 'incidents']);
    Route::get('sites/{site}/dns', [SiteHistoryController::class, 'dns']);
});
