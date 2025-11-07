<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Client\PageController;
use App\Http\Controllers\Client\DashboardController;
use App\Http\Controllers\Admin\AdminController;

// Authentication
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Client endpoints
    Route::middleware('role:client,admin')->group(function () {
        Route::get('/client/pages', [PageController::class, 'index']);
        Route::post('/client/pages', [PageController::class, 'store']);
        Route::get('/client/pages/{client_page}', [PageController::class, 'show']);
        Route::put('/client/pages/{client_page}', [PageController::class, 'update']);
        Route::delete('/client/pages/{client_page}', [PageController::class, 'destroy']);
        Route::post('/client/pages/{client_page}/upload', [PageController::class, 'upload']);
        Route::post('/client/pages/{client_page}/menu', [PageController::class, 'menu']);

        Route::get('/client/dashboard/stats', [DashboardController::class, 'stats']);
        Route::get('/client/dashboard/export', [DashboardController::class, 'exportCsv']);
    });

    // Admin
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/summary', [AdminController::class, 'summary']);
        Route::get('/admin/clients', [AdminController::class, 'clients']);
        Route::post('/admin/themes', [AdminController::class, 'storeTheme']);
        Route::get('/admin/pages', [AdminController::class, 'pages']);
        Route::post('/admin/pages/{clientPage}/publish', [AdminController::class, 'publishPage']);
        Route::get('/admin/stats', [AdminController::class, 'stats']);
        Route::get('/admin/export', [AdminController::class, 'exportCsv']);
    });
});

// Themes list
Route::get('/themes', function() {
    return \App\Models\Theme::orderByDesc('is_default')->orderBy('name')->get();
});


