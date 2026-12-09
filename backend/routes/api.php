<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CronController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\SiteHistoryController;
use App\Http\Controllers\Api\SummaryController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('email/resend', [EmailVerificationController::class, 'resend']);
});

Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

// Public limits the dashboard needs before sign-in.
Route::get('meta', fn () => response()->json([
    'intervals' => config('sitewatch.intervals'),
    'default_interval' => config('sitewatch.default_interval'),
    'max_sites' => config('sitewatch.max_sites'),
]));

// Runs due checks; called every 15 minutes by .github/workflows/scheduler.yml on the free deployment.
Route::match(['get', 'post'], 'cron/run', CronController::class)->middleware('throttle:cron');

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
