<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OtpController;
use App\Http\Controllers\Api\LocaleController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:10,1');
Route::post('/otp/resend', [OtpController::class, 'resend'])->middleware('throttle:10,1');
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/locale', [LocaleController::class, 'update']);
});

require __DIR__ . '/orders.php';
require __DIR__ . '/notifications.php';
require __DIR__ . '/reports.php';
require __DIR__ . '/catalog.php';
