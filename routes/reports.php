<?php

use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/reports/borrowed-books', [ReportController::class, 'borrowedBooks']);
    Route::get('/reports/orders', [ReportController::class, 'orders']);
});
