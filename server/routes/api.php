<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepenseController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EquipeController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        // Changement de son propre mot de passe : tous les rôles authentifiés.
        Route::put('/password', [AuthController::class, 'changerMotDePasse']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/dashboard', DashboardController::class);

    // Lecture : tous les rôles. Écriture : admin + assistant (user = lecture seule).
    Route::apiResource('clients', ClientController::class)->only(['index', 'show']);
    Route::apiResource('clients', ClientController::class)->only(['store', 'update', 'destroy'])->middleware('role:admin,assistant');

    Route::apiResource('produits', ProduitController::class)->only(['index', 'show']);
    Route::apiResource('produits', ProduitController::class)->only(['store', 'update', 'destroy'])->middleware('role:admin,assistant');

    Route::get('/documents/{id}/pdf', [DocumentController::class, 'pdf']);
    Route::apiResource('documents', DocumentController::class)->only(['index', 'show']);
    Route::apiResource('documents', DocumentController::class)->only(['store', 'update', 'destroy'])->middleware('role:admin,assistant');

    // Paiements (factures uniquement) : lecture pour tous, écriture admin + assistant.
    Route::get('/paiements', [PaiementController::class, 'index']);
    Route::get('/documents/{id}/paiements', [PaiementController::class, 'indexParDocument']);
    Route::middleware('role:admin,assistant')->group(function () {
        Route::post('/documents/{id}/paiements', [PaiementController::class, 'store']);
        Route::delete('/documents/{id}/paiements/{pid}', [PaiementController::class, 'destroy']);
    });

    // Dépenses : lecture pour tous, écriture admin + assistant.
    Route::get('/depenses', [DepenseController::class, 'index']);
    Route::middleware('role:admin,assistant')->group(function () {
        Route::post('/depenses', [DepenseController::class, 'store']);
        Route::put('/depenses/{id}', [DepenseController::class, 'update']);
        Route::delete('/depenses/{id}', [DepenseController::class, 'destroy']);
    });

    // Paramètres : lecture pour tous, modification admin uniquement.
    Route::get('/settings/company', [SettingsController::class, 'showCompany']);
    Route::get('/settings/templates', [SettingsController::class, 'showTemplates']);
    Route::get('/settings/numerotation', [SettingsController::class, 'showNumerotation']);
    Route::middleware('role:admin')->group(function () {
        Route::put('/settings/company', [SettingsController::class, 'updateCompany']);
        Route::put('/settings/templates', [SettingsController::class, 'updateTemplates']);
        Route::put('/settings/numerotation', [SettingsController::class, 'updateNumerotation']);
    });

    // Équipe : admin uniquement.
    Route::middleware('role:admin')->group(function () {
        Route::get('/equipe', [EquipeController::class, 'index']);
        Route::post('/equipe', [EquipeController::class, 'store']);
        Route::put('/equipe/{id}', [EquipeController::class, 'update']);
        Route::delete('/equipe/{id}', [EquipeController::class, 'destroy']);
    });
});
