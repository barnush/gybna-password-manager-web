<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\KdfSettingsController;
use App\Http\Controllers\TokenController;
use Illuminate\Support\Facades\Route;

Route::post('/account', [AccountController::class, 'store']);
Route::get('/kdf-settings', [KdfSettingsController::class, 'show']);
Route::post('/tokens', [TokenController::class, 'store']);
