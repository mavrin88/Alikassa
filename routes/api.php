<?php

use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::post('/wallet/deposit-callback', [WalletController::class, 'depositCallback']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/wallet/withdrawal', [WalletController::class, 'createWithdrawal']);
});


