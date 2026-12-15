<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CurrentTokenController;
use App\Http\Controllers\KdfSettingsController;
use App\Http\Controllers\MasterPasswordController;
use App\Http\Controllers\TokenController;
use App\Http\Controllers\VaultItemController;
use Illuminate\Support\Facades\Route;

Route::post('/account', [AccountController::class, 'store']);
Route::get('/kdf-settings', [KdfSettingsController::class, 'show']);
Route::post('/tokens', [TokenController::class, 'store']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/account', [AccountController::class, 'show']);
    Route::delete('/account', [AccountController::class, 'destroy']);
    Route::put('/account/master-password', [MasterPasswordController::class, 'update']);
    Route::delete('/tokens/current', [CurrentTokenController::class, 'destroy']);
    Route::apiResource('vault-items', VaultItemController::class)
        ->parameters(['vault-items' => 'vaultItem']);
    Route::get('/activity-logs', [ActivityLogController::class, 'index']);
});
