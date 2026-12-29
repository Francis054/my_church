<?php

use App\Http\Controllers\API\AnnouncementAPIController;
use App\Http\Controllers\API\AuthAPIController;
use App\Http\Controllers\API\BrandingAPIController;
use App\Http\Controllers\API\ChurchAPIController;
use App\Http\Controllers\API\DuesAPIController;
use App\Http\Controllers\API\DuesPaymentAPIController;
use App\Http\Controllers\API\EventAPIController;
use App\Http\Controllers\API\MemberAPIController;
use App\Http\Controllers\API\PublicSiteAPIController;
use App\Http\Controllers\API\SummaryAPIController;
use App\Http\Controllers\API\TitheAPIController;
use App\Http\Controllers\API\UserAPIController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthAPIController::class, 'register'])->middleware('throttle:register');
Route::post('login', [AuthAPIController::class, 'login'])->middleware('throttle:login');

// Church websites, open to everyone.
Route::get('public/churches/{slug}', [PublicSiteAPIController::class, 'show'])->middleware('throttle:120,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::get('me', [AuthAPIController::class, 'me']);
        Route::put('password', [AuthAPIController::class, 'updatePassword'])->middleware('throttle:10,1');
        Route::post('logout', [AuthAPIController::class, 'logout']);
    });

    // Everyone on the staff can look things up.
    Route::get('church', [ChurchAPIController::class, 'show']);
    Route::get('summary', SummaryAPIController::class);
    Route::apiResource('members', MemberAPIController::class)->only(['index', 'show']);
    Route::apiResource('events', EventAPIController::class)->only(['index', 'show']);
    Route::apiResource('announcements', AnnouncementAPIController::class)->only(['index', 'show']);

    Route::middleware('role:secretary')->group(function () {
        Route::apiResource('members', MemberAPIController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('events', EventAPIController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('announcements', AnnouncementAPIController::class)->only(['store', 'update', 'destroy']);
    });

    // Who gave what is private, so only the treasurer and admins see it.
    Route::middleware('role:treasurer')->group(function () {
        Route::get('dues/{due}/statement', [DuesAPIController::class, 'statement']);
        Route::apiResource('dues', DuesAPIController::class);
        Route::apiResource('dues_payments', DuesPaymentAPIController::class);
        Route::apiResource('tithes', TitheAPIController::class);
    });

    Route::middleware('role:admin')->group(function () {
        Route::put('church', [ChurchAPIController::class, 'update']);
        Route::put('church/branding', [BrandingAPIController::class, 'update']);
        Route::post('church/images/{image}', [BrandingAPIController::class, 'storeImage'])->whereIn('image', ['logo', 'cover_image']);
        Route::delete('church/images/{image}', [BrandingAPIController::class, 'destroyImage'])->whereIn('image', ['logo', 'cover_image']);
        Route::apiResource('users', UserAPIController::class);
    });
});
