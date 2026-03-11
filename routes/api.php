<?php

use App\Http\Controllers\Api\CryptoWalletController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/wallet')->group(function () {
    Route::post('/deposit', [CryptoWalletController::class, 'deposit']);
    Route::post('/withdrawal', [CryptoWalletController::class, 'withdrawal']);
    Route::get('/balance/{userId}/{currency}', [CryptoWalletController::class, 'balance']);
});
