<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/dashboard', DashboardController::class);

    Route::apiResource('clients', ClientController::class);
    Route::apiResource('produits', ProduitController::class);

    Route::get('/documents/{id}/pdf', [DocumentController::class, 'pdf']);
    Route::apiResource('documents', DocumentController::class);

    Route::get('/settings/company', [SettingsController::class, 'showCompany']);
    Route::put('/settings/company', [SettingsController::class, 'updateCompany']);
    Route::get('/settings/templates', [SettingsController::class, 'showTemplates']);
    Route::put('/settings/templates', [SettingsController::class, 'updateTemplates']);
    Route::get('/settings/numerotation', [SettingsController::class, 'showNumerotation']);
    Route::put('/settings/numerotation', [SettingsController::class, 'updateNumerotation']);
});
