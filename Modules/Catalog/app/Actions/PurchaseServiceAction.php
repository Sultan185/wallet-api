<?php

namespace Modules\Catalog\Actions;

use Modules\Wallet\Models\Wallet;
use Modules\Wallet\Models\Transaction;
use Modules\Catalog\Models\Service;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PurchaseServiceAction
{
    /**
     * Purchase a service using wallet balance.
     *
     * @param Wallet $wallet
     * @param Service $service
     * @return Transaction
     */
    public function execute(Wallet $wallet, Service $service): Transaction
    {
        if (!$service->is_active) {
            throw new InvalidArgumentException('Service is not available');
        }

        return DB::transaction(function () use ($wallet, $service) {
            // Lock the wallet to prevent race conditions
            $wallet = Wallet::lockForUpdate()->findOrFail($wallet->id);

            // Validate sufficient balance
            if ($wallet->balance < $service->price) {
                throw new InvalidArgumentException('Insufficient wallet balance to purchase this service');
            }

            // Deduct from wallet
            $wallet->decrement('balance', $service->price);

            // Create transaction record
            $transaction = Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'withdrawal',
                'status' => 'completed',
                'amount' => $service->price,
                'description' => 'Purchase: ' . $service->name,
                'reference_id' => 'SRV-' . $service->id . '-' . uniqid(),
            ]);

            return $transaction;
        });
    }
}
