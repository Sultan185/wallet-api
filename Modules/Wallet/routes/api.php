<?php

use Illuminate\Support\Facades\Route;
use Modules\Wallet\Http\Controllers\WalletController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::get('wallet', [WalletController::class, 'show'])->name('wallet.show');
    Route::post('wallet/deposit', [WalletController::class, 'deposit'])->name('wallet.deposit');
    Route::post('wallet/transfer', [WalletController::class, 'transfer'])->name('wallet.transfer');
    Route::get('wallet/transactions', [WalletController::class, 'transactions'])->name('wallet.transactions');
});
